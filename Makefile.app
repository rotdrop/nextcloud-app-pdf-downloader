# This file is licensed under the Affero General Public License version 3 or
# later. See the COPYING file.
#
# pdf_downloader specific: generate the tc-lib-pdf-font fonts (TCPDF 7 is a thin
# shim around tc-lib-pdf) and ship them with the appstore archive. Included by the Makefile after the shared app.mk.

FONTS_LIB_DIR ?= tecnickcom/tc-lib-pdf-font
# The font tools must run on the unscoped copy, the scoped classes are not
# known to the tool's own autoloader.
UNSCOPED_FONTS_LIB_DIR ?= $(BUILDDIR)/vendor-scoped/$(FONTS_LIB_DIR)
FONTS_SRC_DIR ?= $(UNSCOPED_FONTS_LIB_DIR)/target/fonts
FONTS_DST_DIR ?= vendor/$(FONTS_LIB_DIR)/target/fonts

dev-setup: build-fonts $(FONTS_LIST_FILE)

# TCPDF 7 ships no pre-built fonts, generate the font definitions of
# tc-lib-pdf-font (including DejaVu) in the unscoped build copy and install
# them next to the scoped vendor code.
#@private
build-fonts: stamp.tcpdf-fonts
.PHONY: build-fonts

#@private
stamp.tcpdf-fonts: $(SCOPED_VENDOR_DIR)/autoload.php composer.lock $(MAKEFILE_DEP)
	$(MAKE) -C $(UNSCOPED_FONTS_LIB_DIR) deps fonts
	mkdir -p $(FONTS_DST_DIR)
	$(RSYNC) -a --delete $(FONTS_SRC_DIR)/ $(FONTS_DST_DIR)/
	date > $@

#@private
$(FONTS_LIST_FILE): stamp.tcpdf-fonts
	mkdir -p $(dir $@)
	( echo '{';\
FONTS_LIST="$$(ls -C1 $(FONTS_DST_DIR)/*/*.json)";\
FONTS_COUNT=$$(echo "$$FONTS_LIST"|wc -l);\
INDEX=1;\
for FONT_FILE in $$FONTS_LIST; do\
  MD5=$$(md5sum "$$FONT_FILE"|awk '{ print $$1; }');\
  BASENAME=$$(basename $$FONT_FILE .json);\
  echo -n "  \"$$BASENAME\": \"$$MD5\"";\
  if [ "$$INDEX" -lt "$$FONTS_COUNT" ]; then\
    echo ',';\
  else\
    echo;\
  fi;\
  INDEX=$$(( $$INDEX + 1 ));\
done;\
echo '}'; ) > $(FONTS_LIST_FILE)

# The archive additionally ships the toolkit configuration and the fonts list.
#@private
appstore-copy-fonts:
	mkdir -p $(APPSTORE_SIGN_DIR)/$(APP_NAME)/config
	$(RSYNC) -a -L $(APPSTORE_BLACKLISTED:%=--exclude '%') $(SCOPED_VENDOR_DIR)/rotdrop/nextcloud-app-toolkit/config/ $(FONTS_LIST_FILE) $(APPSTORE_SIGN_DIR)/$(APP_NAME)/config/
.PHONY: appstore-copy-fonts

# Run the PDF-generation unit tests; needs the scoped build and the
# generated fonts (make dev-setup) as well as phpunit.
.PHONY: phpunit
phpunit:
	phpunit --configuration phpunit.xml
