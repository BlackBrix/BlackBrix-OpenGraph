# Build from Source

BlackBrix OpenGraph has a deterministic Joomla installer builder requiring only Python 3.9+ (standard library). Source files remain unchanged.

## Windows (PowerShell)

```powershell
py -3 build.py
```

Alternatively use `python build.py` if Python is on PATH.

## Linux

```sh
python3 build.py
```

The script can also be called from another working directory because paths are resolved relative to the script itself. It reads the version from `opengraph.xml`, validates its file inventory, and writes `dist/plg_system_opengraph-<version>.zip`. It does not embed `.git`, private test plans, local paths, private configuration, or other unlisted files. Entry ordering, timestamps and permissions are normalized so repeated builds produce identical ZIP files.

## Version date

When preparing a new version, set `<creationDate>` in `opengraph.xml` to the date of the corresponding changelog entry. Use exactly one valid calendar date in `YYYY-MM-DD` format. The build rejects missing, duplicate or invalid dates. Rebuilding the same version preserves the date in the manifest.

## Package contents

The installer contains `opengraph.xml`, `LICENSE` and the required files from `services/`, `src/` and `language/`. Documentation, release notes and build tools stay in the source repository. When changing the package contents, update both the manifest and the file list in `build.py`.

## Joomla installation

Upload the produced `dist/*.zip` under **System → Install → Extensions**. Use **System → Manage → Plugins** to enable the updated plugin. Existing saved settings are preserved; new image-popup/gallery switches default to Yes if previously unset.
