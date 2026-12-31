"""Which languages' letters do our fonts have? (Chapter 26)

Reads each font's character map (the list of characters it has a drawing
for) with fontTools, and counts how many letters of each alphabet are in it.
Run it in a folder with fontTools (Chapter 25 installed it in
tools/audit/.venv):

  python3 font-coverage.py web/themes/custom/lens_trail/fonts/*/*.woff2
"""

import sys

from fontTools.ttLib import TTFont

# The letters each language needs, roughly: enough to tell "has it" from
# "has none" and "has some".
ALPHABETS = {
    "English": "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ",
    "Spanish": "áéíóúüñÁÉÍÓÚÜÑ¿¡",
    "German": "äöüßÄÖÜẞ",
    "Polish": "ąćęłńóśźżĄĆĘŁŃÓŚŹŻ",
    "Arabic": "ابتثجحخدذرزسشصضطظعغفقكلمنهوي",
    "Hebrew": "אבגדהוזחטיכלמנסעפצקרשת",
}

for path in sys.argv[1:]:
    characters = TTFont(path).getBestCmap()
    print(path)
    for language, letters in ALPHABETS.items():
        have = sum(1 for letter in letters if ord(letter) in characters)
        print(f"  {language:8} {have:3} of {len(letters)}")
