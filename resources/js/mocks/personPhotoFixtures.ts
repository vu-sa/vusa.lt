import type { PersonPhoto, PhotoTerm } from '@/Types/media';

import type { ApiRoutes } from './emptyApi';

const photo = (id: number, uses: PersonPhoto['uses'] = []): PersonPhoto => ({
  id,
  url: `/images/placeholders/foto${id}.jpg`,
  thumb: `/images/placeholders/foto${id}.jpg`,
  srcset: null,
  width: 1200,
  height: 900,
  focal_point: null,
  alt: null,
  author: null,
  uses,
  can_edit: true,
  can_delete: true,
});

export const personPhotos: PersonPhoto[] = [
  photo(1, [{ slot: 'profile', dutiable_id: null, label: null }]),
  photo(2, [{ slot: 'curators', dutiable_id: 'term-1', label: 'Integracijos koordinatorė' }]),
  photo(3),
];

export const personPhotoRoutes: ApiRoutes = { 'users.photos.index': { data: personPhotos } };

export const photoTerms: PhotoTerm[] = [
  {
    id: 'term-1',
    duty_name: 'Integracijos koordinatorė',
    institution_name: 'VU SA MIF',
    start_date: '2026-07-01',
    end_date: '2027-06-30',
    photo_media: null,
    curators_photo_media: personPhotos[1]!,
    takes_curators_photo: true,
  },
  {
    id: 'term-2',
    duty_name: 'Studentų atstovė',
    institution_name: 'MIF taryba',
    start_date: '2026-07-01',
    end_date: null,
    photo_media: null,
    curators_photo_media: null,
    takes_curators_photo: false,
  },
];
