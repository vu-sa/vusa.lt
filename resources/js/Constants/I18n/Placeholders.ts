export const RESOURCE_PLACEHOLDERS = {
  title: {
    lt: 'pvz. JBL kolonėlė (įkraunama)',
    en: 'e.g. JBL speaker (rechargeable)',
  },
  description: {
    lt: 'pvz. Tikslus modelis: ABC123. Nuoroda internete: ... Naudoti tik perskaičius instrukciją',
    en: 'e.g. Exact model: ABC123. Link on the web: ... Use only after reading the instructions',
  },
};

export const PROBLEM_CATEGORY_PLACEHOLDERS = {
  name: {
    lt: 'pvz. Studijų procesas',
    en: 'e.g. Study process',
  },
  description: {
    lt: 'pvz. Tvarkaraščiai, atsiskaitymai, studijų programų pokyčiai',
    en: 'e.g. Timetables, assessments, study programme changes',
  },
};

export const RESOURCE_CATEGORY_PLACEHOLDERS = {
  name: {
    lt: 'pvz. Prailgintuvai',
    en: 'e.g. Extension cords',
  },
  description: {
    lt: 'pvz. Įvairaus ilgio prailgintuvai, kurie gali būti naudojami įvairiems renginiams',
    en: 'e.g. Extension cords of various lengths that can be used for various events',
  },
};

export const RESERVATION_PLACEHOLDERS = {
  name: {
    lt: 'pvz. Renginys „VU SA dienos“',
    en: 'e.g. Event "VU SR days"',
  },
  description: {
    lt: 'pvz. Visi ištekliai bus naudojami šiam renginiui. Jeigu reikia, galima būtų išteklių A grąžinti anksčiau',
    en: 'e.g. All resources will be used for this event. If necessary, resources A could be returned earlier',
  },
  resource: {
    lt: 'Pasirink išteklių...',
    en: 'Select resource...',
  },
};

/** Examples for bilingual fields, in the language being edited rather than the interface's. */
export const FIELD_EXAMPLES = {
  event: { lt: 'pvz. Studentų dienos', en: 'e.g. Student Days' },
  duty: { lt: 'pvz. Koordinatorius', en: 'e.g. Coordinator' },
  form: { lt: 'pvz. Registracija į stovyklą', en: 'e.g. Camp registration' },
  /** The default the public form shows (`rich-content.form_closed`). */
  formClosed: { lt: 'Atsakymai nebepriimami.', en: 'This form no longer accepts answers.' },
  problem: {
    lt: 'pvz. Per vėlai skelbiami tvarkaraščiai',
    en: 'e.g. Timetables are published too late',
  },
  agendaItem: { lt: 'pvz. Dėl studijų kainų', en: 'e.g. Tuition fees' },
  institution: { lt: 'pvz. Komunikacijos komitetas', en: 'e.g. Communication committee' },
  institutionShort: { lt: 'pvz. Komunikacija', en: 'e.g. Communication' },
  address: { lt: 'pvz. Universiteto g. 3, Vilnius', en: 'e.g. Universiteto St. 3, Vilnius' },
  workingHours: { lt: 'pvz. I–V 9.00–17.00', en: 'e.g. Mon–Fri 9.00–17.00' },
  goal: { lt: 'pvz. Ilgesnis bibliotekos darbo laikas', en: 'e.g. Longer library opening hours' },
  goalResult: {
    lt: 'pvz. Per sesiją biblioteka dirba visą parą',
    en: 'e.g. The library is open around the clock during exams',
  },
  goalStep: {
    lt: 'pvz. Susitikimas su bibliotekos vadovu',
    en: 'e.g. Meeting with the head of the library',
  },
  studySet: { lt: 'pvz. Pirmo kurso konspektai', en: 'e.g. First-year notes' },
  course: { lt: 'pvz. Mikroekonomika', en: 'e.g. Microeconomics' },
  formField: { lt: 'pvz. Fakultetas', en: 'e.g. Faculty' },
  eventType: { lt: 'pvz. Mokymai', en: 'e.g. Training' },
  knowledgeItem: { lt: 'pvz. Studijų programos komitetas', en: 'e.g. Study programme committee' },
  abbreviation: { lt: 'pvz. SPK', en: 'e.g. SPC' },
  learningStep: {
    lt: 'pvz. Susipažink su savo institucija',
    en: 'e.g. Get to know your institution',
  },
  training: { lt: 'pvz. Rudens atstovų mokymai', en: 'e.g. Autumn training' },
  learningSection: { lt: 'pvz. Studijų kokybė', en: 'e.g. Study quality' },
  tag: { lt: 'pvz. Stipendijos', en: 'e.g. Scholarships' },
  action: { lt: 'pvz. Atidaryti posėdžius', en: 'e.g. Open meetings' },
  studyProgram: { lt: 'pvz. Ekonomika', en: 'e.g. Economics' },
  survey: {
    lt: 'pvz. Rudens semestro studijų kokybės apklausa',
    en: 'e.g. Autumn semester study quality survey',
  },
  surveyTemplate: {
    lt: 'pvz. Standartinė renginio grįžtamojo ryšio apklausa',
    en: 'e.g. Standard event feedback survey',
  },
  surveyTemplateCategory: { lt: 'pvz. Studijų kokybė', en: 'e.g. Study quality' },
} as const;

export const FORM_FIELD_EXAMPLES = {
  description: {
    lt: 'Dalyvio vardas bus spausdinamas pažymėjime.',
    en: 'The participant’s name will appear on the certificate.',
  },
  optionValue: { lt: 'pvz. nuotoliu', en: 'e.g. online' },
  optionLabel: { lt: 'pvz. Dalyvausiu nuotoliu', en: 'e.g. I’ll attend online' },
  defaultValue: { lt: 'pvz. Vilnius', en: 'e.g. Vilnius' },
  placeholder: { lt: 'pvz. Vardas Pavardė', en: 'e.g. First and last name' },
};
