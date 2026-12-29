/** What every scene is given; it fills its positioned parent. */
export interface SceneProps {
  /** 0–100 % of the sky. */
  cloudCover: number;
  /** In m/s. */
  wind?: number;
  /** A small tile on the Išvaizda page: drawn stronger, since nothing is read over it. */
  preview?: boolean;
}
