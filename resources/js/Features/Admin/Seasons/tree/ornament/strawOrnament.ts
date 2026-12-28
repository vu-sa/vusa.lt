import type { Point } from '../treeShape';

export interface OrnamentStraw {
  from: Point;
  to: Point;
  depth: number;
}

type Vertex = [number, number, number];

/** A šiaudinukas: an octahedron of six straws' worth of edges, slightly taller than wide. */
const VERTICES: Vertex[] = [
  [0, -1.25, 0],
  [0, 1.25, 0],
  [1, 0, 0],
  [-1, 0, 0],
  [0, 0, 1],
  [0, 0, -1],
];
const EDGES: [number, number][] = [
  [0, 2],
  [0, 3],
  [0, 4],
  [0, 5],
  [1, 2],
  [1, 3],
  [1, 4],
  [1, 5],
  [2, 4],
  [4, 3],
  [3, 5],
  [5, 2],
];

function project(
  vertices: Vertex[],
  edges: [number, number][],
  center: Point,
  radius: number,
  spin: number,
): OrnamentStraw[] {
  const cos = Math.cos(spin);
  const sin = Math.sin(spin);

  const projected = vertices.map(([x, y, z]) => {
    const rx = x * cos + z * sin;
    const rz = -x * sin + z * cos;
    return { x: center.x + rx * radius, y: center.y + y * radius + rz * radius * 0.15, z: rz };
  });

  const vertex = (i: number) => projected[i] ?? { ...center, z: 0 };

  return edges.map(([a, b]) => {
    const from = vertex(a);
    const to = vertex(b);
    return { from, to, depth: ((from.z + to.z) / 2 + 1) / 2 };
  });
}

const byDepth = (straws: OrnamentStraw[]) => straws.sort((a, b) => a.depth - b.depth);

/** Projects the ornament turned by `spin` around its vertical axis, centred on `center`. */
export function strawOrnament(center: Point, radius: number, spin: number): OrnamentStraw[] {
  return byDepth(project(VERTICES, EDGES, center, radius, spin));
}

/** A slender double pyramid on a hexagon: the taller special ornament. */
export function tallStrawOrnament(center: Point, radius: number, spin: number): OrnamentStraw[] {
  const ring = Array.from({ length: 6 }, (_, k): Vertex => [
    Math.cos((Math.PI * k) / 3) * 0.75,
    0,
    Math.sin((Math.PI * k) / 3) * 0.75,
  ]);
  const vertices: Vertex[] = [[0, -1.7, 0], [0, 1.7, 0], ...ring];
  const edges: [number, number][] = ring.flatMap((_, k): [number, number][] => [
    [0, k + 2],
    [1, k + 2],
    [k + 2, ((k + 1) % 6) + 2],
  ]);
  return byDepth(project(vertices, edges, center, radius, spin));
}

/**
 * A šiaudinis sodas: a large octahedron with four small ones hanging from its corners — the
 * traditional straw garden, kept to two levels so it stays legible at ornament size.
 */
export function gardenStrawOrnament(center: Point, radius: number, spin: number): OrnamentStraw[] {
  const big = project(VERTICES, EDGES, center, radius, spin);
  const smalls = [
    [1, 0],
    [-1, 0],
    [0, 1],
    [0, -1],
  ].flatMap(([cx, cz]) => {
    const x = (cx ?? 0) * Math.cos(spin) + (cz ?? 0) * Math.sin(spin);
    const z = -(cx ?? 0) * Math.sin(spin) + (cz ?? 0) * Math.cos(spin);
    const corner = { x: center.x + x * radius, y: center.y + z * radius * 0.15 };
    const hangs = { x: corner.x, y: corner.y + radius * 0.75 };
    const thread: OrnamentStraw = {
      from: corner,
      to: { x: hangs.x, y: hangs.y - radius * 0.4 * 1.25 },
      depth: (z + 1) / 2,
    };
    return [
      thread,
      ...project(VERTICES, EDGES, hangs, radius * 0.4, -spin * 1.5).map((straw) => ({
        ...straw,
        depth: straw.depth * 0.5 + (z + 1) / 4,
      })),
    ];
  });
  return byDepth([...big, ...smalls]);
}
