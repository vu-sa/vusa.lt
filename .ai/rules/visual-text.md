---
paths:
  - 'resources/js/Components/Statistics/**'
  - 'resources/js/Components/Overview/**'
  - 'resources/js/Components/Analytics/**'
  - 'resources/js/Features/Admin/**'
  - 'resources/js/Pages/Admin/**'
---

# Text in visuals

## Visuals carry no sentences
A chart, number tile, legend, chart panel or scroll story shows a title, numbers, axis and row names, and labels of one to three words. Marks, position, icons and arrows say the rest.
- A change is `Patterns/ChangeMark` beside the figure („39% ↑7“), never words on a line of their own. It is green when better and red when worse: pass `lower-is-better` where a drop is good, `unit="points"` between two percentages and `from` for a count. Its words are for hover and screen readers, which is enough for "never colour alone".
- Counts behind a rate („124 / 322“) go in the tooltip or the ⓘ, not under the figure.
- An explanation goes behind `Patterns/InfoHint` (the `#info` slot of `StatisticsPanel` and `ChartPanel`), in one or two plain sentences. A panel with nothing to explain has no ⓘ.
- A footer holds only short technical context without which the figures would be misread, e.g. „Mažiau nei 10 balsavimų: IF 3 / 3“.
- Asked to clean up text, delete it. Moving a sentence to a footer is not cleaning up.
- Before finishing, list every word the visual shows and remove what the picture already says.
`resources/js/__tests__/visualText.test.ts` fails when a chart component shows a sentence.

## The rest of the admin follows the same habit
A page lead, card description or section description stays only when it states a consequence or a fact the page does not show. „Tvarkyk žymas“ under „Žymos“ goes. Hints under form fields and explanations in Settings stay when they pass that test.
Copy is plain Lithuanian: „Peržiūrėti vėluojančias institucijas“, not „Rodyti institucijas, kurių žinios vėluoja“.
