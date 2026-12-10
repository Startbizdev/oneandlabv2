import { looksLikeBloodTestRequest } from '@oneandlab/shared-utils';

describe('« Autre » décrivant une prise de sang', () => {
  it.each(['bilan sanguin', 'Bilan Sanguin complet', 'prise de sang à jeun', 'Prise de sang', 'analyses de sang', 'NFS + CRP', 'Bilan biologique', 'bilan hépatique', 'prélèvement sanguin'])(
    'reconnaît « %s »',
    (text) => {
      expect(looksLikeBloodTestRequest(text)).toBe(true);
    },
  );

  it.each(['', 'pansement du talon', 'glycémie capillaire', 'retrait de fils', 'injection insuline', 'bilan de chute', 'sondage'])(
    'laisse passer « %s »',
    (text) => {
      expect(looksLikeBloodTestRequest(text)).toBe(false);
    },
  );
});
