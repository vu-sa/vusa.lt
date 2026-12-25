/** A photo Pradžia's hero can show (App\Services\Appearance\HeroPhotos). */
export interface HeroPhoto {
  /** `auto`, `community:<key>` or `tenant:<id>`; what the preference stores. */
  key: string;
  url: string;
  thumb: string;
  srcset: string | null;
  focalPoint: string | null;
  label: string | null;
}
