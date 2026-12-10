import { inAppShareWhatsappText, inAppShareWhatsappUrl } from '@oneandlab/shared-utils';

const ID = '7c1e2a40-1111-4222-8333-944455556666';

describe('« Prévenir aussi par WhatsApp » après un envoi dans Cary', () => {
  it('ne met que le lien du partage, sans numéro de destinataire', () => {
    const url = inAppShareWhatsappUrl('opinion', 'https://cary.bio/', ID);
    expect(url.startsWith('https://wa.me/?text=')).toBe(true);
    const text = decodeURIComponent(url.slice('https://wa.me/?text='.length));
    expect(text).toBe(`Bonjour, je vous ai envoyé une demande d’avis sur Cary. Elle est visible après connexion :\nhttps://cary.bio/partages/${ID}`);
  });

  it('distingue la fiche patient de la demande d’avis', () => {
    expect(inAppShareWhatsappText('record', 'https://cary.bio', ID)).toContain('la fiche d’un patient');
    expect(inAppShareWhatsappText('record', 'https://cary.bio', ID)).not.toContain('avis');
  });
});
