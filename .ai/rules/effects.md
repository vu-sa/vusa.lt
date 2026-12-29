---
paths:
  - 'resources/js/Features/Admin/{Appearance,Seasons}/**'
  - 'resources/js/Composables/{useEffectFrames,useSteppedAnimations}.ts'
  - 'resources/js/Components/Patterns/Turtle*.vue'
  - 'resources/css/admin/quiet.css'
---

# Background effects

## Decoration that never ends runs on the shared clock
Draw it with `useEffectFrames` (30 times a second for the whole page, 60 when the person picks smooth animations; `every: 3` for slow drifts) and step endless CSS animations with `useSteppedAnimations`. A single one left to itself, however small, makes Firefox put the whole window together at the screen's rate. No full-screen `mix-blend-mode` or window-sized canvas above 1×: both are redone with every snowflake.
