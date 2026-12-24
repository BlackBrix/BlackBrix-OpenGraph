#!/usr/bin/env python3
"""Build a reproducible Joomla installer from the explicit source-file allowlist."""

from pathlib import Path
import re
import sys
import xml.etree.ElementTree as ET
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED

ROOT = Path(__file__).resolve().parent
MANIFEST = ROOT / "opengraph.xml"

# Installer payload: no repository metadata, fixtures, private plans or build tooling.
FILES = (
    "opengraph.xml",
    "services/provider.php",
    "src/Extension/OpenGraph.php",
    "src/Service/ImageTags.php",
    "language/de-DE/plg_system_opengraph.ini",
    "language/de-DE/plg_system_opengraph.sys.ini",
    "language/en-GB/plg_system_opengraph.ini",
    "language/en-GB/plg_system_opengraph.sys.ini",
    "LICENSE",
    "README.md",
    "CHANGELOG.md",
    "SECURITY.md",
    "DISCLAIMER.md",
    "BUILD.md",
    "RELEASE_1.1.1.md",
    "RELEASE_1.1.0.md",
    "RELEASE_1.1.0-alpha2.md",
    "RELEASE_1.1.0-alpha1.md",
    "RELEASE_1.0.8.md",
    "RELEASE_1.0.7.md",
    "docs/ARTICLE_TAGS.md",
    "docs/CONFIGURATION.md",
)


def main() -> int:
    try:
        version = ET.parse(MANIFEST).getroot().findtext("version", "").strip()
    except (OSError, ET.ParseError) as exc:
        raise ValueError(f"Invalid Joomla manifest: {exc}") from exc
    if not re.fullmatch(r"\d+\.\d+\.\d+(?:-(?:alpha|beta|rc)[0-9]+)?", version):
        raise ValueError(f"Unsupported manifest version: {version!r}")

    payload = {}
    for relative in FILES:
        path = ROOT / relative
        if path.is_symlink() or not path.is_file():
            raise ValueError(f"Missing or unsafe installer file: {relative}")
        data = path.read_bytes()
        if relative in {"LICENSE", "opengraph.xml"} and not data:
            raise ValueError(f"Empty required installer file: {relative}")
        payload[relative] = data

    # Verify the manifest file inventory matches the explicit build whitelist.
    manifest_root = ET.parse(MANIFEST).getroot()
    declared = set()
    for item in manifest_root.findall("./files/*"):
        if item.tag == "filename":
            declared.add((item.text or "").strip())
        elif item.tag == "folder":
            folder = (item.text or "").strip()
            declared.update(f for f in FILES if f.startswith(folder + "/"))
        else:
            raise ValueError(f"Unrecognized manifest file entry: {item.tag}")
    if declared != set(FILES) - {"opengraph.xml"}:
        raise ValueError("Manifest and build allowlist do not agree")

    dest = ROOT / "dist" / f"plg_system_opengraph-{version}.zip"
    dest.parent.mkdir(parents=True, exist_ok=True)
    with ZipFile(dest, "w", compression=ZIP_DEFLATED, compresslevel=9) as archive:
        for name in sorted(payload):
            info = ZipInfo(name, date_time=(2020, 1, 1, 0, 0, 0))
            info.create_system = 3
            info.external_attr = (0o100644 << 16)
            info.compress_type = ZIP_DEFLATED
            archive.writestr(info, payload[name], compress_type=ZIP_DEFLATED, compresslevel=9)
    print(f"Created {dest}")
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except (ValueError, OSError) as exc:
        print(f"Build failed: {exc}", file=sys.stderr)
        sys.exit(1)
