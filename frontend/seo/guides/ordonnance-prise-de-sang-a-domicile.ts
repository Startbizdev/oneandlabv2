import type { SeoEditorialArticle } from '../types'

const article: SeoEditorialArticle = {
  path: '/guides/ordonnance-prise-de-sang-a-domicile',
  image: '/images/landing/pexels/guide-ordonnance.webp',
  category: 'Ordonnance',
  title: 'Ordonnance prise de sang à domicile : le guide | Cary',
  description:
    'Faut-il une ordonnance pour une prise de sang à domicile et être remboursé ? Ce qu’elle doit mentionner, les analyses sans ordonnance, quoi préparer.',
  keywords:
    'ordonnance prise de sang à domicile, ordonnance bilan sanguin, mention à domicile ordonnance, prise de sang sans ordonnance, remboursement analyses ordonnance',
  breadcrumbs: [
    { name: 'Accueil', path: '/' },
    { name: 'Guides', path: '/guides' },
  ],
  sections: [
    {
      title: 'Faut-il une ordonnance pour une prise de sang à domicile ?',
      paragraphs: [
        'En pratique, oui : l’ordonnance indique au professionnel et au laboratoire quelles analyses faire, et elle conditionne le remboursement. Sans ordonnance, les analyses ne sont en principe prises en charge ni par l’Assurance Maladie ni par la mutuelle.',
        'Le mémo de l’Assurance Maladie destiné aux infirmiers rappelle que tout acte doit être prescrit pour être facturé. Côté laboratoire, des réseaux nationaux comme Cerballiance indiquent que la plupart des analyses peuvent être faites à votre demande sans ordonnance, après signature d’un formulaire, mais qu’elles restent alors entièrement à votre charge.',
        'L’ordonnance est en général rédigée par votre médecin. Si vous avez un doute sur une prescription, c’est lui qu’il faut interroger, pas le préleveur.',
      ],
    },
    {
      title: 'Que doit mentionner l’ordonnance ?',
      paragraphs: [
        'L’ordonnance doit lister les analyses à réaliser. Si la prise de sang est le seul soin fait chez vous par un infirmier, elle doit aussi porter la mention « à domicile » pour que le déplacement soit pris en charge.',
        'Selon le mémo de l’Assurance Maladie, pour une prescription de biologie, l’infirmier peut facturer le prélèvement même si l’ordonnance ne précise ni qui doit prélever (par exemple « à faire par IDEL ») ni le mot « prise de sang ». En revanche, la mention « à domicile » est nécessaire lorsque le prélèvement veineux est réalisé de manière isolée à domicile.',
        'Si le déplacement à domicile n’est pas prescrit, ameli.fr indique que l’infirmier peut appliquer un dépassement d’honoraires « avec tact et mesure », qui n’est pas remboursé par l’Assurance Maladie.',
        'Les consignes particulières, comme le jeûne ou une heure précise de prélèvement, figurent souvent sur l’ordonnance ou sont données par le laboratoire. Lisez-la avant le rendez-vous pour vous y préparer.',
      ],
    },
    {
      title: 'Ordonnance bizone : le cas des patients en ALD',
      paragraphs: [
        'Si vous êtes en affection de longue durée, votre médecin utilise une ordonnance bizone. Les examens liés à l’ALD, inscrits dans la partie haute, sont remboursés à 100 % du tarif de base, les autres aux taux habituels.',
        'Selon ameli.fr, la zone 1 regroupe les soins en rapport avec l’ALD, dont les examens biologiques et les soins infirmiers, et la zone 2 les soins liés à d’autres maladies, remboursés à 60 % pour ces mêmes actes. Transmettez bien l’ordonnance complète au professionnel.',
      ],
    },
    {
      title: 'Combien de temps une ordonnance d’analyses reste-t-elle valable ?',
      paragraphs: [
        'Nous n’avons pas trouvé de durée de validité officielle propre aux ordonnances d’analyses de biologie sur les sites de l’Assurance Maladie ou du service public. Le plus sûr est de faire le prélèvement dans les délais voulus par votre médecin et de demander au laboratoire en cas de doute.',
        'Les durées publiées sur ameli.fr (3 mois pour une première délivrance en pharmacie, 1 an au plus pour la durée d’un traitement) concernent les ordonnances de médicaments. Elles ne doivent pas être appliquées telles quelles à une prise de sang. Une ordonnance ancienne peut aussi ne plus correspondre à votre état de santé : votre médecin est le mieux placé pour le dire.',
      ],
    },
    {
      title: 'Peut-on faire des analyses sans ordonnance ?',
      paragraphs: [
        'Oui, la plupart des analyses peuvent être faites à votre demande, mais elles ne sont alors pas remboursées. Il existe des exceptions encadrées, comme le dépistage de certaines infections sexuellement transmissibles en laboratoire.',
        'Depuis le 1er septembre 2024, le dispositif Mon test IST permet de se faire dépister sans ordonnance et sans rendez-vous dans les laboratoires de biologie médicale pour le VIH, l’hépatite B, la syphilis, la gonorrhée et la chlamydiose. Le dépistage du VIH est sans avance de frais pour tous, les quatre autres le sont pour les moins de 26 ans. Au-delà de 26 ans, ces quatre dépistages sont remboursés aux taux habituels.',
        'Ce dispositif se fait au laboratoire. Pour une prise de sang à domicile organisée avec Cary, prévoyez une ordonnance.',
      ],
    },
    {
      title: 'Que préparer avant le rendez-vous ?',
      paragraphs: [
        'Préparez l’ordonnance, votre carte Vitale ou attestation de droits, et votre carte de mutuelle. Avec Cary, vous pouvez les joindre dans votre espace dès la réservation.',
        'Sur Cary, vous choisissez le soin, l’adresse et le créneau sur le site ou l’application iOS. La demande est proposée aux infirmiers libéraux ou laboratoires partenaires disponibles dans votre secteur, et vous recevez une confirmation par SMS et par e-mail. Vous pouvez aussi réserver pour un proche, en joignant ses propres documents.',
        'Si vous avez plusieurs ordonnances de médecins différents, signalez-le. Le réseau Biogroup explique par exemple qu’il ouvre un dossier par ordonnance, que chaque médecin reçoit les résultats qu’il a demandés et qu’un seul prélèvement suffit.',
        'Le jour venu, gardez l’ordonnance papier à portée de main, indiquez vos traitements en cours et respectez les consignes de préparation, notamment le jeûne s’il est demandé.',
      ],
    },
    {
      title: 'Sources',
      paragraphs: [
        'Ameli – Mémo à destination des infirmiers (août 2025) – https://www.ameli.fr/sites/default/files/Documents/Installation_Memo_infirmier.pdf',
        'Ameli – Actes à domicile : indemnités spécifiques des infirmiers – https://www.ameli.fr/infirmier/exercice-liberal/facturation-remuneration/tarifs-conventionnels/actes-domicile',
        'Ameli – Prise en charge en ALD exonérante – https://www.ameli.fr/assure/droits-demarches/maladie-accident-hospitalisation/affection-longue-duree-ald/prise-en-charge-ald-exonerante',
        'Ameli – Bien lire et utiliser une ordonnance de médicaments – https://www.ameli.fr/assure/sante/medicaments/utiliser-recycler-medicaments/lire-ordonnance-medicaments',
        'Ameli – Mon test IST : dépistage en laboratoire sans ordonnance – https://www.ameli.fr/laboratoire-danalyses-medicales/exercice-liberal/prise-charge-patients/depistage-ist/mon-test-ist-depistage-en-laboratoire-sans-ordonnance',
        'Cerballiance – Préparer ma visite – https://www.cerballiance.fr/fr/preparer-ma-visite',
        'Cerballiance – Questions avant l’examen – https://www.cerballiance.fr/fr/faq/avant-lexamen',
        'Biogroup – Foire aux questions patients – https://biogroup.fr/patients/foire-aux-questions/',
      ],
    },
  ],
  faq: [
    {
      question: 'Une ordonnance est-elle obligatoire pour être remboursé ?',
      answer:
        'Oui. Sans ordonnance, les analyses faites à votre demande ne sont prises en charge ni par l’Assurance Maladie ni par la mutuelle, sauf dispositifs particuliers comme Mon test IST en laboratoire.',
      sourceUrl: 'https://www.cerballiance.fr/fr/preparer-ma-visite',
      sourceLabel: 'Cerballiance – Préparer ma visite',
    },
    {
      question: 'L’ordonnance doit-elle préciser « à domicile » ?',
      answer:
        'Oui lorsque la prise de sang est le seul soin réalisé chez vous par un infirmier. Sans prescription du déplacement, l’infirmier peut facturer un dépassement d’honoraires non remboursé.',
      sourceUrl: 'https://www.ameli.fr/sites/default/files/Documents/Installation_Memo_infirmier.pdf',
      sourceLabel: 'Ameli – Mémo à destination des infirmiers',
    },
    {
      question: 'L’ordonnance doit-elle dire « prise de sang par infirmier » ?',
      answer:
        'Non. Pour une prescription de biologie, l’Assurance Maladie indique que l’infirmier peut facturer le prélèvement même si l’ordonnance ne nomme ni le préleveur ni l’acte de prélèvement.',
      sourceUrl: 'https://www.ameli.fr/sites/default/files/Documents/Installation_Memo_infirmier.pdf',
      sourceLabel: 'Ameli – Mémo à destination des infirmiers',
    },
    {
      question: 'Puis-je faire un dépistage du VIH sans ordonnance ?',
      answer:
        'Oui, dans les laboratoires de biologie médicale, sans rendez-vous et sans avance de frais, dans le cadre de Mon test IST. Pour l’hépatite B, la syphilis, la gonorrhée et la chlamydiose, la prise en charge à 100 % concerne les moins de 26 ans.',
      sourceUrl:
        'https://www.ameli.fr/laboratoire-danalyses-medicales/exercice-liberal/prise-charge-patients/depistage-ist/mon-test-ist-depistage-en-laboratoire-sans-ordonnance',
      sourceLabel: 'Ameli – Mon test IST',
    },
    {
      question: 'Puis-je envoyer mon ordonnance avant la visite ?',
      answer:
        'Oui. Sur Cary, vous pouvez joindre l’ordonnance, la carte Vitale et la carte de mutuelle dans votre espace au moment de la réservation, y compris lorsque vous réservez pour un proche.',
    },
  ],
}

export default article
