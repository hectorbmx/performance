const arms = [
  { code: 'lateral_deltoids', path: 'M72 64Q58 62 52 78Q50 92 56 98L68 96Q72 80 72 64Z' },
  { code: 'brachioradialis', path: 'M49 138L63 138Q62 165 58 188L44 186Q45 160 49 138Z' },
];

export const BODY_SILHOUETTE = 'M92 46L92 58L70 62Q50 66 46 98L40 140L38 190L46 196L56 190L66 140L72 120L74 180Q68 200 68 214L70 300L72 330L72 396L86 398L90 340L98 300L99 190Z';

export const BODY_ZONES = {
  front: [
    ...arms,
    { code: 'pectorals', path: 'M74 68L99 70L99 100Q84 106 72 98Q70 82 74 68Z' },
    { code: 'biceps', path: 'M54 100L67 98Q68 118 64 134L50 134Q50 116 54 100Z' },
    { code: 'quadriceps', path: 'M70 214L98 214L96 300Q88 312 76 304Q68 260 70 214Z' },
    { code: 'gastrocnemius', path: 'M74 330L92 330Q90 365 86 392L78 392Q73 360 74 330Z' },
  ],
  back: [
    ...arms,
    { code: 'upper_trapezius', path: 'M99 54L99 100L80 78L86 58Z' },
    { code: 'latissimus_dorsi', path: 'M72 98L98 102L98 150Q84 150 74 126Z' },
    { code: 'triceps', path: 'M54 100L67 98Q68 118 64 134L50 134Q50 116 54 100Z' },
    { code: 'glutes', path: 'M70 182L99 180L99 214Q80 220 70 204Z' },
    { code: 'hamstrings', path: 'M70 218L98 218L96 304Q86 310 74 302Z' },
    { code: 'gastrocnemius', path: 'M72 322L92 322Q92 360 86 386L78 386Q70 360 72 322Z' },
  ],
};

export const BODY_GROUPS: Record<string, { name: string; codes: string[] }> = {
  lateral_deltoids: { name: 'Hombros', codes: ['anterior_deltoids', 'lateral_deltoids', 'posterior_deltoids'] },
  brachioradialis: { name: 'Antebrazo', codes: ['brachioradialis'] },
  pectorals: { name: 'Pecho', codes: ['pectorals'] },
  upper_trapezius: { name: 'Trapecio', codes: ['upper_trapezius'] },
  latissimus_dorsi: { name: 'Espalda', codes: ['latissimus_dorsi', 'upper_back'] },
  gastrocnemius: { name: 'Pantorrillas', codes: ['gastrocnemius', 'soleus'] },
};
