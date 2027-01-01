# The hikes' routes and starting points

Six GPX routes, one for each of the club's hikes in the first book, and the coordinates of the four meeting places. Chapter 28's site script puts them on the test sites.

## Where they come from

- **Starting points** (`starting-points.json`): OpenStreetMap's data, looked up with the [Overpass API](https://overpass-api.de/) on 2027-01-01. OpenStreetMap has no car park mapped at St Margaret's Loch, so that one is the roadside parking on Queen's Drive by the loch's north-east shore.
- **Routes** (`*.gpx`): drawn with [BRouter](https://brouter.de/), a free route planner that works on OpenStreetMap's data, with its `hiking-mountain` profile, through the waypoints in `waypoints.json` (latitude, longitude), chosen to follow each hike's description. `make_routes.py` is the script that fetched them (`python3 make_routes.py <folder> waypoints.json [route…]`): it snaps nothing itself (the helper waypoints in `waypoints.json` were snapped to the nearest path first) and trims the short tails a helper waypoint just off a path leaves behind.
- The sunrise route on Arthur's Seat takes the path along the top of Salisbury Crags: the northern part of the Radical Road, below the crags, has been closed since 2018 because of rockfall (checked 2027-01-01).

## License

The routes and coordinates are derived from OpenStreetMap's data, so they're under the [Open Database License](https://opendatacommons.org/licenses/odbl/) (ODbL), not the book's CC BY-SA: © OpenStreetMap contributors. Each GPX file says so in its `<metadata>`. If you change a route and publish it, it stays under the ODbL, with the same credit.

The heights (`<ele>`) come from BRouter's elevation data. They're good enough for a profile's shape, but summing every rise overestimates the climb, so smooth them before quoting a total.
