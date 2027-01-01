# Changelog

All notable changes to `capell-app/extra-widgets` will be documented in this file.

## Unreleased

- Every field of the audio playlist, before and after, content reveal, countdown, data chart, hotspots, live poll and location map has a plain name in English and German.
- The button link of a countdown is checked while you type it in the form: it starts with / for a page of this site or with https:// for another one.
- Each page has a live poll of its own, in each of its languages. A copy of a page, a site or a translation asks its own question and counts its own votes.
- Lists, clean-ups and links between tables find their rows through an index. Run the new migration.
- A click on the picture of a slide opens the address of its button. Needs Layout Builder 1.0.68 or later.
- A countdown on a site whose locale names a country, such as `de_DE`, tells screen readers the time left in the words of its language. It told them in English.
