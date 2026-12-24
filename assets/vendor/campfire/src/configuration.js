export const materials = Object.freeze({
  oak: new URL('../demo/media/oak.webp', import.meta.url).href,
  flame: new URL('../demo/media/flame.webp', import.meta.url).href,
  gas: new URL('../demo/media/gas-start.png', import.meta.url).href,
  still: new URL('../demo/media/campfire-still.webp', import.meta.url).href,
});

const ranges = [
  { key: 'flameHeight', label: 'Flame height', min: 45, max: 160 },
  { key: 'fireIntensity', label: 'Fire intensity', min: 30, max: 220 },
];
export const defaults = Object.freeze({ flameHeight: 100, fireIntensity: 100 });

export function normalize(input = {}) {
  const options = { ...defaults };
  for (const { key, min, max } of ranges) {
    const raw = input?.[key];
    if (typeof raw !== 'number' && !(typeof raw === 'string' && raw.trim())) continue;
    const value = Number(raw);
    if (Number.isFinite(value)) options[key] = Math.min(max, Math.max(min, Math.round(value)));
  }
  return options;
}

export const configurationContract = Object.freeze({
  schemaVersion: 1, templateId: 'campfire', title: 'Campfire',
  defaults, normalize, toRuntimeOptions: normalize, actions: [], presets: [],
  groups: [{ id: 'fire', title: 'Fire', level: 'simple', fields: ranges.map(range => ({
    ...range, type: 'range', step: 1, unit: '%', numberInput: true,
  })) }],
});
