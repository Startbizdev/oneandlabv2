/**
 * Découpe un titre de section en phrase « référence » : début en gris clair, fin en encre, pastille d'icône entre les deux.
 * Ex. « Pensé pour vos tournées, pas contre elles » → gris « Pensé pour vos tournées, » + icône + encre « pas contre elles ».
 */
export function statementParts(title: string, icon?: string) {
  const words = title.trim().split(/\s+/);
  if (words.length < 3) return [{ text: title, strong: true }];
  // Coupe après une virgule si elle existe dans la seconde moitié du début, sinon ~55 % / 45 %.
  let cut = Math.max(1, Math.round(words.length * 0.55));
  const commaIdx = words.findIndex((w, i) => i > 0 && i < words.length - 1 && /[,:]$/.test(w));
  if (commaIdx >= 0) cut = commaIdx + 1;
  const head = words.slice(0, cut).join(' ');
  const tail = words.slice(cut).join(' ');
  return [
    { text: `${head} ` },
    ...(icon ? [{ text: '', icon }] : []),
    { text: tail, strong: true },
  ];
}
