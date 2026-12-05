#!/usr/bin/env python
"""
MegaTheme icon-font subsetter.

The `megatheme` icon font ships ~415 glyphs but a given site uses only a
handful. This tool builds a subset containing ONLY the icons your content
actually references, then emits a small .woff2 (plus .ttf/.woff fallbacks).

WHY IT'S OPT-IN
---------------
MegaTheme icons are selected in the theme templates and, crucially, inside
Elementor content that is stored in the WordPress database (post meta /
`_elementor_data`). A scan of PHP/JS files alone will miss DB-stored picks and
strip icons that are really in use. So you MUST point this at every place an
icon class can appear, and verify the result before shipping.

USAGE
-----
  python subset_icons.py --scan <dir> [--scan <dir> ...] \
                         [--names extra_icons.txt] [--keep-all-fallbacks] [--apply]

  --scan   Directory to grep for `m-icon-<name>` usages. Repeatable.
           Point this at your active theme AND any custom plugins.
  --names  Text file with one icon class (or bare name) per line. Use this to
           add icons picked via Elementor's icon control / stored in the DB.
           (Export them with the companion query in README-icons.md.)
  --keep-all-fallbacks  Also write subset .ttf and .woff (default: woff2 only).
  --apply  Overwrite the live font files in ../includes/icon/fonts/.
           WITHOUT this flag, output goes to ./subset_out/ for review.

Requires: fonttools, brotli   (pip install fonttools brotli)
"""
import argparse, os, re, sys, shutil
from fontTools.subset import Subsetter, Options
from fontTools.ttLib import TTFont

HERE = os.path.dirname(os.path.abspath(__file__))
ICON_DIR = os.path.normpath(os.path.join(HERE, "..", "includes", "icon"))
CSS = os.path.join(ICON_DIR, "style.css")
FONTS = os.path.join(ICON_DIR, "fonts")
SRC_TTF = os.path.join(FONTS, "megatheme.ttf")

# Icons we never want dropped even if the scan misses them (edit as needed).
ALWAYS_KEEP = set()

def parse_css():
    """Return {icon_name: set_of_codepoints} from style.css."""
    text = open(CSS, encoding="utf-8").read()
    # Matches:  .m-icon-foo:before { content: "\ee20"; }
    #     and:  .m-icon-foo .path2:before { content: "\ee21"; }
    pat = re.compile(r'\.m-icon-([a-z0-9-]+)(?:\s+\.[a-z0-9-]+)?:before\s*\{[^}]*?content:\s*"\\([0-9a-fA-F]+)"', re.S)
    mapping = {}
    for name, hexcp in pat.findall(text):
        mapping.setdefault(name, set()).add(int(hexcp, 16))
    return mapping

def scan_dirs(dirs):
    """Return set of icon names referenced as m-icon-<name> under given dirs."""
    ref = re.compile(r'm-icon-([a-z0-9-]+)')
    exts = (".php", ".js", ".jsx", ".ts", ".html", ".htm", ".twig", ".css", ".json")
    found = set()
    for d in dirs:
        for root, _, files in os.walk(d):
            for fn in files:
                if not fn.lower().endswith(exts):
                    continue
                p = os.path.join(root, fn)
                # skip the icon library's own definition files
                if os.path.normpath(p).startswith(os.path.normpath(ICON_DIR)):
                    continue
                try:
                    found.update(ref.findall(open(p, encoding="utf-8", errors="ignore").read()))
                except OSError:
                    pass
    return found

def load_names_file(path):
    out = set()
    for line in open(path, encoding="utf-8"):
        s = line.strip().replace("m-icon-", "")
        if s and not s.startswith("#"):
            out.add(s)
    return out

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--scan", action="append", default=[])
    ap.add_argument("--names")
    ap.add_argument("--keep-all-fallbacks", action="store_true")
    ap.add_argument("--apply", action="store_true")
    args = ap.parse_args()

    if not os.path.exists(SRC_TTF):
        sys.exit(f"Source font not found: {SRC_TTF}")

    css_map = parse_css()
    print(f"CSS defines {len(css_map)} icon classes.")

    used_names = set(ALWAYS_KEEP)
    used_names |= scan_dirs(args.scan)
    if args.names:
        used_names |= load_names_file(args.names)

    if not used_names:
        sys.exit("No icons matched. Pass --scan <theme-dir> and/or --names file. "
                 "Refusing to build an empty subset.")

    known = used_names & set(css_map)
    unknown = used_names - set(css_map)
    if unknown:
        print(f"WARNING: {len(unknown)} referenced names are not in the font "
              f"(typos or non-megatheme icons): {sorted(unknown)[:10]}...")

    codepoints = set()
    for n in known:
        codepoints |= css_map[n]
    print(f"Keeping {len(known)} icons -> {len(codepoints)} glyphs.")

    out_dir = FONTS if args.apply else os.path.join(HERE, "subset_out")
    os.makedirs(out_dir, exist_ok=True)

    opts = Options()
    opts.flavor = "woff2"
    opts.desubroutinize = True
    opts.name_IDs = ["*"]
    opts.notdef_outline = True
    opts.layout_features = ["*"]

    def build(flavor, ext):
        font = TTFont(SRC_TTF)
        o = Options(); o.flavor = flavor; o.notdef_outline = True
        sub = Subsetter(options=o)
        sub.populate(unicodes=codepoints)
        sub.subset(font)
        dst = os.path.join(out_dir, f"megatheme.{ext}")
        font.flavor = flavor
        font.save(dst)
        return dst, os.path.getsize(dst)

    dst, size = build("woff2", "woff2")
    print(f"  {dst}  ->  {size:,} bytes")
    if args.keep_all_fallbacks:
        for flavor, ext in (("woff", "woff"), (None, "ttf")):
            d, s = build(flavor, ext)
            print(f"  {d}  ->  {s:,} bytes")

    print("\nDone." + ("" if args.apply else
          "\nReview subset_out/ then re-run with --apply to overwrite the live font."))

if __name__ == "__main__":
    main()
