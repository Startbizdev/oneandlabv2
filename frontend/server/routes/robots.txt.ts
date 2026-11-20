export default defineEventHandler((event) => {
  const origin = String(useRuntimeConfig(event).public.siteUrl || 'https://cary.bio').replace(/\/$/, '');
  setHeader(event, 'Content-Type', 'text/plain; charset=utf-8');
  return [
    'User-agent: *', 'Allow: /',
    // Pages de compte (connexion, inscriptions) : explorables pour que leur « noindex » soit lu et respecté.
    ...['nurse', 'pro', 'lab', 'patient'].map(path => `Allow: /${path}/register`),
    ...['admin', 'nurse', 'pro', 'lab', 'subaccount', 'preleveur', 'patient', 'profile', 'rendez-vous'].map(path => `Disallow: /${path}/`),
    // Photos des fiches publiques : seule partie de l'API à explorer (images des pages).
    'Allow: /api/public/profile-photo/',
    'Disallow: /api/',
    `Sitemap: ${origin}/sitemap.xml`, '',
  ].join('\n');
});
