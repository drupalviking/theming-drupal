"""Fetch a hiking route from BRouter through waypoints, report length and climb."""
import json, math, sys, time, urllib.parse, urllib.request, xml.etree.ElementTree as ET
OUT = sys.argv[1]
ROUTES = json.load(open(sys.argv[2]))
only = sys.argv[3:] 
def dist(a, b):
    R = 6371000; p1, p2 = math.radians(a[0]), math.radians(b[0]); dp = p2 - p1; dl = math.radians(b[1] - a[1])
    h = math.sin(dp/2)**2 + math.cos(p1)*math.cos(p2)*math.sin(dl/2)**2
    return 2*R*math.asin(math.sqrt(h))
for name, r in ROUTES.items():
    lonlats = "|".join(f"{lon},{lat}" for lat, lon in r["points"])
    url = "https://brouter.de/brouter?" + urllib.parse.urlencode({"lonlats": lonlats, "profile": r.get("profile", "hiking-mountain"), "alternativeidx": 0, "format": "gpx"})
    import os
    if name in only or not os.path.exists(f"{OUT}/{name}.raw.gpx"):
        req = urllib.request.Request(url, headers={"User-Agent": "book-research-script/1.0"})
        gpx = urllib.request.urlopen(req, timeout=60).read()
        open(f"{OUT}/{name}.raw.gpx", "wb").write(gpx)
        time.sleep(5)
    gpx = open(f"{OUT}/{name}.raw.gpx", "rb").read()
    ns = {"g": "http://www.topografix.com/GPX/1/1"}
    pts = [(float(p.get("lat")), float(p.get("lon")), float((p.find("g:ele", ns).text if p.find("g:ele", ns) is not None else 0))) for p in ET.fromstring(gpx).iter("{http://www.topografix.com/GPX/1/1}trkpt")]
    # A helper waypoint just off the path leaves a short tail: the track goes
    # to it and comes back the same way. Trim the tail, only at waypoints.
    HELPERS = {(55.839803, -3.284183), (55.848846, -3.287558), (55.85379, -3.27346), (55.85881, -3.254892), (55.945496, -3.148907), (55.952752, -3.158627)}
    for wp in [w for w in r["points"][1:-1] if tuple(w) in HELPERS]:
        k = min(range(len(pts)), key=lambda i: dist(pts[i], wp))
        a, b = k, k
        while a > 0 and b < len(pts) - 1 and dist(pts[a - 1], pts[b + 1]) < 12 and dist(pts[a-1], pts[k]) < 250:
            a -= 1; b += 1
        if b - a >= 2:
            del pts[a + 1:b + 1]
    km = sum(dist(pts[i], pts[i+1]) for i in range(len(pts)-1)) / 1000
    gain = sum(max(0, pts[i+1][2] - pts[i][2]) for i in range(len(pts)-1))
    open(f"{OUT}/{name}.pts.json", "w").write(json.dumps(pts))
    print(f"{name}: {km:.1f} km (hike says {r['km']}), climb about {gain:.0f} m, {len(pts)} points")
    time.sleep(1)
