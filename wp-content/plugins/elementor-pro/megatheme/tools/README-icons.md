# MegaTheme icon-font optimization

Two optimizations for `megatheme/includes/icon/` — one already applied, one opt-in.

## 1. woff2 (APPLIED)

`style.css` now offers a `woff2` source (listed before ttf/woff) and uses
`font-display: swap` instead of `block`. The full `megatheme.woff2` is
**475 KB vs 1.12 MB** for the ttf/woff — a 58% smaller download, and modern
browsers pick it automatically.

Regenerate it after the icon font changes:

```bash
cd megatheme/includes/icon/fonts
python -c "from fontTools.ttLib import TTFont; f=TTFont('megatheme.ttf'); f.flavor='woff2'; f.save('megatheme.woff2')"
```

## 2. Subsetting (OPT-IN — needs your content)

`subset_icons.py` builds a font containing only the icons you actually use.
Even keeping every defined icon it drops to ~278 KB; a real per-site subset is
usually well under 100 KB.

**Why it isn't automatic:** MegaTheme icons are chosen in theme templates and,
importantly, inside Elementor content stored in the database (`_elementor_data`).
A file scan alone can't see DB-stored picks, so you must feed the tool every
source before trusting the result.

### Step 1 — export icon classes used in Elementor DB content

Run in phpMyAdmin / wp-cli (adjust `wp_` table prefix). This pulls every
`m-icon-...` class out of saved Elementor data into a list you can paste into a
file:

```sql
SELECT DISTINCT REGEXP_SUBSTR(meta_value, 'm-icon-[a-z0-9-]+') AS icon
FROM wp_postmeta
WHERE meta_key = '_elementor_data'
  AND meta_value REGEXP 'm-icon-[a-z0-9-]+';
```

Save the results (one name per line) to `used_icons.txt`. Also add anything set
in Customizer/theme options the same way.

### Step 2 — build the subset (review first)

```bash
cd megatheme/tools
python subset_icons.py \
  --scan ../../../../themes/<your-active-theme> \
  --names used_icons.txt \
  --keep-all-fallbacks
```

Output goes to `megatheme/tools/subset_out/` for inspection. Open a page that
uses icons against these files before committing.

### Step 3 — apply

```bash
python subset_icons.py --scan ../../../../themes/<your-active-theme> --names used_icons.txt --keep-all-fallbacks --apply
```

`--apply` overwrites the live files in `../includes/icon/fonts/`. Keep a backup
of the originals (they're in git) so you can rebuild if you add icons later.

Requires: `pip install fonttools brotli`
