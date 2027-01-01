// Every book's front and back, to compare the series: python3 tools/cover.py --all.
#import "series.typ": front, back
#for n in range(1, 5) { front(n); pagebreak(); back(n); if n < 4 { pagebreak() } }
