import { describe, expect, it } from 'vite-plus/test';

import { entityTypeRegistry, FAMILY, getEntityTypeDefinition } from '@/Constants/entityTypes';
import { ModelEnum } from '@/Types/enums';

describe('entity type registry', () => {
  it('contains exactly one definition for every model enum value', () => {
    expect(Object.keys(entityTypeRegistry).sort()).toEqual(Object.values(ModelEnum).sort());
  });

  it('gives related records one colour family', () => {
    const families = (...types: ModelEnum[]) =>
      new Set(types.map((type) => entityTypeRegistry[type].category));

    expect(
      families(ModelEnum.MEETING, ModelEnum.AGENDA_ITEM, ModelEnum.PROBLEM, ModelEnum.GOAL),
    ).toEqual(new Set([FAMILY.representation]));
    expect(families(ModelEnum.INSTITUTION, ModelEnum.TENANT, ModelEnum.STUDY_PROGRAM)).toEqual(
      new Set([FAMILY.structure]),
    );
    expect(families(ModelEnum.USER, ModelEnum.DUTY, ModelEnum.ROLE, ModelEnum.PERMISSION)).toEqual(
      new Set([FAMILY.people]),
    );
    expect(
      families(ModelEnum.PAGE, ModelEnum.NEWS, ModelEnum.CALENDAR, ModelEnum.NAVIGATION),
    ).toEqual(new Set([FAMILY.website]));
    expect(new Set(Object.values(FAMILY)).size).toBe(8);
  });

  it('resolves both backend values and generated enum keys', () => {
    expect(getEntityTypeDefinition('meeting')).toBe(entityTypeRegistry[ModelEnum.MEETING]);
    expect(getEntityTypeDefinition('MEETING')).toBe(entityTypeRegistry[ModelEnum.MEETING]);
    expect(getEntityTypeDefinition('missing')).toBeNull();
  });

  it('resolves the camelCase translation keys pages name types by', () => {
    expect(getEntityTypeDefinition('eventType')).toBe(entityTypeRegistry[ModelEnum.EVENT_TYPE]);
    expect(getEntityTypeDefinition('StudyProgram')).toBe(
      entityTypeRegistry[ModelEnum.STUDY_PROGRAM],
    );
  });
});
