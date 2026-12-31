"""Compare a theme's translatable texts with its .po file (Chapter 26).

Lists the texts the theme's code asks to translate that the .po file is
missing, and the .po file's texts the code no longer uses. Run it when a
template, script or hook gets a new text:

  python3 check-po.py web/themes/custom/lens_trail translations/es.po

It reads the usual ways a theme asks: 'text'|t in Twig, {% trans %} blocks
(their simple forms), Drupal.t() in JavaScript, and t() or $this->t() in PHP,
each with a context when there is one. It's a helper, not a full extractor:
the Potx module (drupal.org/project/potx) does that.
"""

import pathlib
import re
import sys

STRING = r"""(?:'((?:\\'|[^'])*)'|"((?:\\"|[^"])*)")"""
# What follows the text: the rest of the call, where a context may be.
CONTEXT = r"""context['"]?\s*[:=]>?\s*['"]([^'"]+)['"]"""

PATTERNS = {
    ".twig": [re.compile(STRING + r"\|t\b(\([^)]*\))?")],
    ".js": [re.compile(r"\bDrupal\.t\(\s*" + STRING + r"([^)]*\)?)")],
    ".php": [re.compile(r"(?:->|\b)t\(\s*" + STRING + r"([^)]*\)?)")],
}
TRANS = re.compile(r"{%\s*trans\s*%}(.*?){%\s*endtrans\s*%}", re.S)


def unescape(text):
    return text.replace("\\'", "'").replace('\\"', '"')


def code_texts(theme):
    found = set()
    for path in pathlib.Path(theme).rglob("*"):
        if path.suffix not in PATTERNS or "node_modules" in path.parts or "build" in path.parts:
            continue
        source = path.read_text(encoding="utf-8")
        for pattern in PATTERNS[path.suffix]:
            for match in pattern.finditer(source):
                text = unescape(match.group(1) if match.group(1) is not None else match.group(2))
                context = re.search(CONTEXT, match.group(3) or "")
                found.add((context.group(1) if context else "", text))
        if path.suffix == ".twig":
            for block in TRANS.findall(source):
                # {{ count }} becomes @count, {{ items.current }} @items.current.
                block = re.sub(r"{{\s*([\w.]+)\s*}}", r"@\1", block)
                singular = block.split("{% plural")[0].strip()
                found.add(("", " ".join(singular.split())))
    return found


def po_texts(po_file):
    found = set()
    context = ""
    for line in pathlib.Path(po_file).read_text(encoding="utf-8").splitlines():
        if line.startswith("msgctxt "):
            context = line[9:-1]
        elif line.startswith("msgid ") and line != 'msgid ""':
            found.add((context, line[7:-1].replace('\\"', '"')))
            context = ""
    return found


def main():
    theme, po_file = sys.argv[1], sys.argv[2]
    in_code, in_po = code_texts(theme), po_texts(po_file)
    missing, unused = sorted(in_code - in_po), sorted(in_po - in_code)
    for context, text in missing:
        print(f"missing: {text!r}" + (f" (context {context!r})" if context else ""))
    for context, text in unused:
        print(f"unused:  {text!r}" + (f" (context {context!r})" if context else ""))
    print(f"{len(in_code)} texts in the code, {len(missing)} missing, {len(unused)} unused.")
    sys.exit(1 if missing else 0)


if __name__ == "__main__":
    main()
