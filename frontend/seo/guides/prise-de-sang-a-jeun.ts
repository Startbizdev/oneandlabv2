import type { SeoEditorialArticle } from '../types'

const article: SeoEditorialArticle = {
  path: '/guides/prise-de-sang-a-jeun',
  image: '/images/landing/pexels/guide-a-jeun.webp',
  category: 'Préparation',
  title: 'Prise de sang à jeun : durée, eau, café, médicaments | Cary',
  description:
    'Faut-il être à jeun pour une prise de sang ? Analyses concernées, durée du jeûne, eau, café, médicaments et conseils pour un prélèvement à domicile.',
  keywords:
    'prise de sang à jeun, combien d’heures à jeun prise de sang, eau avant prise de sang, café avant prise de sang, bilan lipidique à jeun, glycémie à jeun',
  breadcrumbs: [
    { name: 'Accueil', path: '/' },
    { name: 'Guides', path: '/guides' },
  ],
  sections: [
    {
      title: 'Faut-il être à jeun pour une prise de sang ?',
      paragraphs: [
        'Pas toujours : seules certaines analyses demandent d’être à jeun, et de nombreuses prises de sang peuvent se faire après un repas. La consigne qui compte est celle de votre ordonnance, de votre médecin ou du laboratoire.',
        'Le réseau de laboratoires Inovie rappelle que si l’ordonnance n’impose pas de jeûne et qu’aucune consigne ne vous a été donnée, ces restrictions ne sont généralement pas nécessaires. En cas de doute, appelez le laboratoire avant le rendez-vous.',
      ],
    },
    {
      title: 'Pour quelles analyses le jeûne est-il généralement demandé ?',
      paragraphs: [
        'Le jeûne est classiquement demandé pour la glycémie à jeun et pour le bilan lipidique (cholestérol, triglycérides). D’autres analyses, comme l’hémoglobine glyquée, n’en ont pas besoin.',
        'Selon ameli.fr, la glycémie utilisée pour le diagnostic du diabète est mesurée après un jeûne de 8 heures. Le bilan lipidique se fait sur une prise de sang à jeun, ce qui suppose de ne rien manger ni boire, sauf de l’eau, pendant les 12 heures qui précèdent.',
        'Toujours selon ameli.fr, il n’est pas nécessaire d’être à jeun pour l’hémoglobine glyquée (HbA1c) : la prise de sang peut se faire à n’importe quel moment de la journée, même après un repas.',
        'Cette liste n’est pas complète : chaque laboratoire publie ses propres conditions de prélèvement. Fiez-vous à la consigne donnée pour vos analyses.',
      ],
    },
    {
      title: 'Combien d’heures faut-il rester à jeun ?',
      paragraphs: [
        'En général entre 8 et 12 heures selon l’analyse, et 12 heures pour un bilan lipidique d’après ameli.fr. Il ne sert à rien de prolonger le jeûne au-delà de ce qui est demandé.',
        'Inovie recommande, sauf indication contraire, un jeûne de 10 à 12 heures, et précise qu’au-delà de 12 heures certains paramètres peuvent être modifiés. Synlab conseille de demander au laboratoire si le jeûne est nécessaire, avec un minimum de 8 à 12 heures. En pratique, le dîner de la veille est le dernier repas.',
      ],
    },
    {
      title: 'Eau, café, tabac : qu’a-t-on le droit de faire ?',
      paragraphs: [
        'L’eau est autorisée et même conseillée. Le café, le thé, les boissons sucrées, les jus de fruits et l’alcool sont à éviter pendant le jeûne.',
        'Cerballiance indique qu’un verre d’eau plate est toléré pour la plupart des analyses, même à jeun, et que l’eau gazeuse est à éviter. Inovie précise que le café, même sans sucre, peut modifier certains résultats.',
        'Les laboratoires conseillent aussi de ne pas fumer ni vapoter avant le prélèvement, et d’éviter les efforts physiques intenses dans les 24 heures qui précèdent. Pour le bilan lipidique, ameli.fr conseille aussi d’éviter de fumer et de ne pas avoir d’activité physique intense avant la prise de sang.',
      ],
    },
    {
      title: 'Faut-il prendre ses médicaments avant une prise de sang ?',
      paragraphs: [
        'N’arrêtez jamais un traitement de vous-même : demandez à votre médecin ou au laboratoire ce qu’il faut faire pour vos analyses. La réponse dépend du médicament et de ce qui est mesuré.',
        'Les consignes varient selon les laboratoires : Inovie indique que les traitements habituels doivent le plus souvent être poursuivis, tandis que Cerballiance recommande de ne pas prendre son traitement avant un bilan sanguin et de faire la prise de sang toujours au même moment quand on suit l’efficacité d’un traitement. Ces avis généraux ne remplacent pas celui de votre prescripteur.',
        'Ameli.fr rappelle que de nombreux médicaments peuvent modifier les résultats d’un bilan lipidique : signalez toujours vos traitements au médecin et au préleveur. Si vous êtes diabétique ou si vous prenez un traitement qui impose de manger, parlez du jeûne avec votre médecin avant le rendez-vous.',
      ],
    },
    {
      title: 'Prise de sang à jeun à domicile : nos conseils pour le matin',
      paragraphs: [
        'Réservez un créneau tôt le matin pour limiter la durée du jeûne, et préparez la veille l’ordonnance et vos cartes. Prévoyez un petit-déjeuner à prendre juste après le prélèvement.',
        'Sur Cary, vous choisissez le créneau qui vous convient lors de la réservation, sur le site ou l’application iOS. La demande est proposée aux infirmiers libéraux ou laboratoires partenaires disponibles dans votre secteur, et la confirmation arrive par SMS et par e-mail. Indiquez dans la demande si vous devez être à jeun.',
        'Le matin, buvez un verre d’eau, installez-vous dans une pièce calme et éclairée, et ayez l’ordonnance à portée de main. Si vous avez mangé par erreur, dites-le au professionnel : il vous dira, avec le laboratoire, s’il vaut mieux reporter.',
        'Le réseau Biogroup signale que certains laboratoires ne réalisent plus de prélèvements après une certaine heure, pour que les tubes arrivent à temps au plateau technique. Un créneau matinal laisse plus de marge.',
      ],
    },
    {
      title: 'Sources',
      paragraphs: [
        'Ameli – Qu’est-ce que le diabète ? – https://www.ameli.fr/assure/sante/themes/diabete-adulte/diabete-comprendre/definition',
        'Ameli – Diabète : les analyses de sang et d’urines – https://www.ameli.fr/assure/sante/themes/diabete-adulte/diabete-suivi/analyses-sang-urines',
        'Ameli – Le bilan lipidique – https://www.ameli.fr/assure/sante/assurance-maladie/comment-reduire-mon-risque-cardiovasculaire/mieux-prevenir-le-risque-cardiovasculaire/les-examens-pour-explorer-le-risque-cardiovasculaire/le-bilan-lipidique',
        'Inovie – Prise de sang à jeun : combien de temps faut-il rester à jeun ? – https://inovie.fr/faq/comment-etre-a-jeun-avant-une-prise-de-sang/',
        'Inovie – Puis-je boire de l’eau, du café ou fumer avant ma prise de sang ? – https://inovie.fr/faq/puis-je-boire-de-leau-du-cafe-ou-fumer-avant-ma-prise-de-sang/',
        'Cerballiance – Questions avant l’examen – https://www.cerballiance.fr/fr/faq/avant-lexamen',
        'Cerballiance – Préparer ma visite – https://www.cerballiance.fr/fr/preparer-ma-visite',
        'Synlab – Avant de venir – https://www.synlab.fr/patient/avant-de-venir/',
        'Biogroup – Foire aux questions patients – https://biogroup.fr/patients/foire-aux-questions/',
      ],
    },
  ],
  faq: [
    {
      question: 'Combien d’heures à jeun pour un bilan lipidique ?',
      answer:
        '12 heures selon ameli.fr : ne rien manger ni boire, sauf de l’eau, pendant les 12 heures qui précèdent la prise de sang. Suivez toutefois la consigne de votre laboratoire si elle diffère.',
      sourceUrl:
        'https://www.ameli.fr/assure/sante/themes/diabete-adulte/diabete-suivi/analyses-sang-urines',
      sourceLabel: 'Ameli – Diabète : les analyses de sang et d’urines',
    },
    {
      question: 'Peut-on boire de l’eau avant une prise de sang à jeun ?',
      answer:
        'Oui, l’eau plate est autorisée et même recommandée, sauf consigne particulière du médecin ou du laboratoire. Les boissons sucrées, le café et le thé sont à éviter.',
      sourceUrl:
        'https://inovie.fr/faq/puis-je-boire-de-leau-du-cafe-ou-fumer-avant-ma-prise-de-sang/',
      sourceLabel: 'Inovie – Eau, café et tabac avant une prise de sang',
    },
    {
      question: 'Peut-on boire un café sans sucre avant une prise de sang à jeun ?',
      answer:
        'Non, si le jeûne est demandé : le café, même sans sucre, peut modifier certains résultats. En cas de doute, demandez au laboratoire.',
      sourceUrl:
        'https://inovie.fr/faq/puis-je-boire-de-leau-du-cafe-ou-fumer-avant-ma-prise-de-sang/',
      sourceLabel: 'Inovie – Eau, café et tabac avant une prise de sang',
    },
    {
      question: 'Faut-il être à jeun pour l’hémoglobine glyquée (HbA1c) ?',
      answer:
        'Non. Selon ameli.fr, la prise de sang pour l’hémoglobine glyquée peut se faire à n’importe quel moment de la journée, même après un repas.',
      sourceUrl:
        'https://www.ameli.fr/assure/sante/themes/diabete-adulte/diabete-suivi/analyses-sang-urines',
      sourceLabel: 'Ameli – Diabète : les analyses de sang et d’urines',
    },
    {
      question: 'Dois-je arrêter mes médicaments avant la prise de sang ?',
      answer:
        'N’arrêtez jamais un traitement sans avis médical. Certaines analyses demandent des consignes particulières : demandez à votre médecin prescripteur ou au laboratoire.',
      sourceUrl: 'https://inovie.fr/faq/comment-etre-a-jeun-avant-une-prise-de-sang/',
      sourceLabel: 'Inovie – Prise de sang à jeun',
    },
  ],
}

export default article
