import type { SeoEditorialArticle } from '../types'

const article: SeoEditorialArticle = {
  path: '/guides/prise-de-sang-a-domicile-prix-remboursement',
  image: '/images/landing/pexels/guide-prix-remboursement.webp',
  category: 'Remboursement',
  title: 'Prise de sang à domicile : prix et remboursement | Cary',
  description:
    'Ce que coûte une prise de sang à domicile, ce que rembourse l’Assurance Maladie, le rôle de la mutuelle et du tiers payant : les règles officielles.',
  keywords:
    'prix prise de sang à domicile, remboursement prise de sang, tarif infirmier prise de sang, indemnité de déplacement infirmier, analyses de biologie remboursement, tiers payant laboratoire',
  breadcrumbs: [
    { name: 'Accueil', path: '/' },
    { name: 'Guides', path: '/guides' },
  ],
  sections: [
    {
      title: 'Combien coûte une prise de sang à domicile ?',
      paragraphs: [
        'Le prix d’une prise de sang à domicile se compose de deux parties : le geste de prélèvement avec le déplacement du professionnel, et les analyses faites ensuite par le laboratoire. Les tarifs de base sont fixés au niveau national par l’Assurance Maladie et, sur ordonnance, ils sont en grande partie remboursés.',
        'Pour un infirmier libéral conventionné en métropole, la lettre clé AMI vaut 3,35 € depuis novembre 2026 (avenant 11 à la convention infirmière, approuvé par arrêté du 5 mai 2026 ; elle passera à 3,45 € le 1er novembre 2027). L’indemnité forfaitaire de déplacement (IFD) est de 2,75 € et la majoration d’acte unique (MAU) de 1,35 €. La nomenclature des actes (NGAP) cote le prélèvement par ponction veineuse directe AMI 1,5.',
        'À titre d’exemple de calcul à partir de ces valeurs officielles : 1,5 × 3,35 € donne environ 5,03 € pour le prélèvement, auxquels s’ajoutent l’IFD de 2,75 € et, si la prise de sang est le seul acte de la visite, la MAU de 1,35 €. Des indemnités kilométriques peuvent s’ajouter selon la distance. Le montant réellement facturé dépend de votre situation : demandez au professionnel de vous le préciser avant la visite.',
        'Le prix des analyses dépend de ce que le médecin a prescrit. Chaque examen a une cotation dans la nomenclature des actes de biologie médicale (NABM) : le laboratoire peut vous indiquer le montant pour votre ordonnance.',
      ],
    },
    {
      title: 'Qu’est-ce qui est remboursé par l’Assurance Maladie ?',
      paragraphs: [
        'Sur ordonnance, l’Assurance Maladie rembourse 60 % du tarif de base pour les actes des infirmiers et pour les analyses de biologie. Le reste, appelé ticket modérateur, peut être pris en charge par votre mutuelle.',
        'Selon le tableau officiel d’ameli.fr, les actes de biologie (cotés B) sont remboursés à 60 %. Les prélèvements faits par les auxiliaires médicaux, les directeurs de laboratoire non médecins et les auxiliaires de laboratoire non infirmiers sont aussi remboursés à 60 %, contre 70 % lorsqu’ils sont faits par un médecin, un chirurgien-dentiste ou une sage-femme. Ces taux s’appliquent aussi au domicile du malade.',
        'Deux sommes restent à votre charge et ne sont pas remboursées par la mutuelle. Une franchise médicale de 1 € par acte paramédical (par exemple l’acte de l’infirmier), plafonnée à 4 € par jour pour un même professionnel. Une participation forfaitaire de 2 € par acte de biologie, plafonnée à 8 € par jour et par laboratoire. Chacune est plafonnée à 70 € par personne et par an selon ameli.fr.',
        'Sont notamment exonérés de la franchise et de la participation forfaitaire : les moins de 18 ans, les bénéficiaires de la Complémentaire santé solidaire, et les femmes enceintes à partir du 1er jour du 6e mois de grossesse jusqu’au 12e jour après l’accouchement.',
      ],
    },
    {
      title: 'Le déplacement à domicile est-il remboursé ?',
      paragraphs: [
        'Oui, quand le médecin a prescrit les soins à domicile : l’indemnité forfaitaire de déplacement et, le cas échéant, les indemnités kilométriques s’ajoutent au prix de l’acte et sont prises en charge. Si le déplacement n’est pas prescrit, l’infirmier peut facturer un dépassement d’honoraires, qui n’est pas remboursé.',
        'Pour un infirmier, ameli.fr précise que les indemnités kilométriques ne s’appliquent que si vous n’habitez pas la même agglomération que lui et à plus de 2 km en plaine ou 1 km en montagne. Les valeurs publiées sont de 0,35 € par km en plaine et 0,50 € par km en montagne, après un abattement de 2 km aller et 2 km retour en plaine (1 km en montagne).',
        'Pour un prélèvement réalisé seul à domicile, le mémo de l’Assurance Maladie destiné aux infirmiers indique que l’ordonnance doit porter la mention « à domicile ». Pensez à le demander à votre médecin si vous ne pouvez pas vous déplacer.',
      ],
    },
    {
      title: 'Infirmier libéral ou préleveur du laboratoire : quelle différence pour le prix ?',
      paragraphs: [
        'Les deux sont remboursés sur ordonnance aux mêmes taux de 60 % pour le prélèvement et les analyses. La différence tient surtout à la facturation : l’infirmier facture son acte et son déplacement selon la NGAP, le laboratoire facture le prélèvement et les analyses selon la NABM.',
        'Avec un infirmier libéral, il y a deux facturations distinctes : celle de l’infirmier (prélèvement, déplacement) et celle du laboratoire (analyses). Avec un préleveur envoyé par le laboratoire, tout passe par le laboratoire, qui peut appliquer le tiers payant y compris sur le prélèvement, les frais de déplacement et les majorations associés.',
        'Pour les laboratoires, ameli.fr indique qu’un dépassement d’honoraires reste exceptionnel mais est possible en cas d’exigence particulière du patient, par exemple un prélèvement à domicile à un horaire précis ou la demande expresse d’un préleveur. Ce dépassement doit figurer sur la feuille de soins et n’est pas remboursé par l’Assurance Maladie. Demandez avant le rendez-vous s’il y en aura un.',
      ],
    },
    {
      title: 'Majorations de nuit, dimanche et jours fériés',
      paragraphs: [
        'Des majorations existent pour les actes infirmiers de nuit, le dimanche et les jours fériés, mais elles sont réservées aux situations où l’état du malade justifie l’urgence. Une prise de sang programmée à votre convenance un dimanche ne relève normalement pas de ce cas.',
        'Les montants publiés par ameli.fr pour les infirmiers sont de 9,15 € de 20 h à 23 h et de 5 h à 8 h, 18,30 € de 23 h à 5 h, et 8,50 € le dimanche et les jours fériés. La NGAP considère comme actes de nuit ceux faits entre 20 h et 8 h, à condition que l’appel ait eu lieu entre 19 h et 7 h, et le mémo de l’Assurance Maladie indique que la mention nuit, dimanche ou férié doit figurer sur la prescription.',
      ],
    },
    {
      title: 'Mutuelle, tiers payant, ALD et grossesse',
      paragraphs: [
        'La mutuelle complète le remboursement de l’Assurance Maladie selon votre contrat, et le tiers payant vous évite d’avancer tout ou partie des frais. En ALD ou en fin de grossesse, la prise en charge peut monter à 100 % du tarif de base.',
        'Au laboratoire, le tiers payant s’applique de droit notamment pour les patients en affection de longue durée (ALD), les bénéficiaires de la Complémentaire santé solidaire ou de l’AME, et les accidents du travail. Il peut aussi être proposé à tous les patients sur la part obligatoire. Gardez votre carte Vitale et votre carte de mutuelle à portée de main.',
        'En ALD, les examens biologiques et soins infirmiers liés à votre maladie, prescrits dans la partie haute de l’ordonnance bizone, sont remboursés à 100 % du tarif de base. Ceux qui ne sont pas liés à l’ALD restent remboursés à 60 %.',
        'Pendant la grossesse, les examens biologiques obligatoires du suivi sont pris en charge à 100 %. À partir du 1er jour du 6e mois et jusqu’au 12e jour après l’accouchement, tous les frais médicaux remboursables, analyses comprises, sont pris en charge à 100 % du tarif de base avec dispense d’avance de frais.',
        'Avec Cary, vous pouvez joindre votre ordonnance, votre carte Vitale et votre carte de mutuelle dans votre espace au moment de la réservation, pour que le professionnel dispose des informations utiles à la facturation. Cary ne fixe pas les tarifs : ils dépendent des règles ci-dessus et du professionnel qui intervient.',
      ],
    },
    {
      title: 'Sources',
      paragraphs: [
        'Ameli – Tarifs conventionnels des infirmiers libéraux – https://www.ameli.fr/infirmier/exercice-liberal/facturation-remuneration/tarifs-conventionnels/tarifs',
        'FNI – Avenant n°11 : AMI à 3,35 € en novembre 2026 puis 3,45 € au 1er novembre 2027 – https://fni.fr/avenant-n11-les-principales-mesures/',
        'Ameli – Actes à domicile : indemnités spécifiques des infirmiers – https://www.ameli.fr/infirmier/exercice-liberal/facturation-remuneration/tarifs-conventionnels/actes-domicile',
        'Ameli – Nomenclatures NGAP et LPP (NGAP en téléchargement) – https://www.ameli.fr/infirmier/exercice-liberal/facturation-remuneration/nomenclatures-ngap-lpp',
        'Ameli – Mémo à destination des infirmiers (août 2025) – https://www.ameli.fr/sites/default/files/Documents/Installation_Memo_infirmier.pdf',
        'Ameli – Tableaux récapitulatifs des taux de remboursement – https://www.ameli.fr/assure/remboursements/rembourse/tableau-recapitulatif-taux-remboursement',
        'Ameli – La franchise médicale – https://www.ameli.fr/assure/remboursements/reste-charge/franchise-medicale',
        'Ameli – La participation forfaitaire de 2 € – https://www.ameli.fr/assure/remboursements/reste-charge/participation-forfaitaire-2-euros',
        'Ameli – Tiers payant au laboratoire – https://www.ameli.fr/laboratoire-danalyses-medicales/exercice-liberal/facturation-remuneration/pratique-tiers-payant/pratiquer-tiers-payant',
        'Ameli – Prise en charge en ALD exonérante – https://www.ameli.fr/assure/droits-demarches/maladie-accident-hospitalisation/affection-longue-duree-ald/prise-en-charge-ald-exonerante',
        'Ameli – Grossesse : suivi et prise en charge – https://www.ameli.fr/assure/droits-demarches/famille/maternite-paternite-adoption/grossesse',
      ],
    },
  ],
  faq: [
    {
      question: 'Combien coûte l’acte de prise de sang d’un infirmier libéral ?',
      answer:
        'La NGAP cote le prélèvement par ponction veineuse directe AMI 1,5, et la lettre clé AMI vaut 3,35 € en métropole depuis novembre 2026, soit environ 5,03 €. À domicile s’ajoutent l’indemnité forfaitaire de déplacement de 2,75 € et, si c’est le seul acte, la majoration d’acte unique de 1,35 €.',
      sourceUrl:
        'https://www.ameli.fr/infirmier/exercice-liberal/facturation-remuneration/tarifs-conventionnels/tarifs',
      sourceLabel: 'Ameli – Tarifs conventionnels des infirmiers libéraux',
    },
    {
      question: 'À quel taux une prise de sang est-elle remboursée ?',
      answer:
        'Sur ordonnance, les analyses de biologie et le prélèvement fait par un infirmier ou un préleveur non médecin sont remboursés à 60 % du tarif de base. Votre mutuelle peut compléter selon votre contrat.',
      sourceUrl:
        'https://www.ameli.fr/assure/remboursements/rembourse/tableau-recapitulatif-taux-remboursement',
      sourceLabel: 'Ameli – Tableaux récapitulatifs des taux de remboursement',
    },
    {
      question: 'Que reste-t-il à ma charge après la mutuelle ?',
      answer:
        'En général, la franchise médicale de 1 € par acte paramédical et la participation forfaitaire de 2 € par acte de biologie, que la mutuelle ne rembourse pas, ainsi qu’un éventuel dépassement d’honoraires. Certaines personnes en sont exonérées, comme les moins de 18 ans.',
      sourceUrl: 'https://www.ameli.fr/assure/remboursements/reste-charge/franchise-medicale',
      sourceLabel: 'Ameli – La franchise médicale',
    },
    {
      question: 'Les frais de déplacement sont-ils remboursés ?',
      answer:
        'Oui, lorsque le médecin a prescrit les soins à domicile. Si le déplacement n’est pas prescrit, l’infirmier peut appliquer un dépassement d’honoraires, non remboursé par l’Assurance Maladie.',
      sourceUrl:
        'https://www.ameli.fr/infirmier/exercice-liberal/facturation-remuneration/tarifs-conventionnels/actes-domicile',
      sourceLabel: 'Ameli – Actes à domicile : indemnités spécifiques',
    },
    {
      question: 'Suis-je remboursé à 100 % si je suis en ALD ?',
      answer:
        'Oui pour les examens et soins liés à votre ALD, prescrits dans la partie haute de l’ordonnance bizone, sur la base du tarif de l’Assurance Maladie. Les examens sans lien avec l’ALD restent remboursés aux taux habituels.',
      sourceUrl:
        'https://www.ameli.fr/assure/droits-demarches/maladie-accident-hospitalisation/affection-longue-duree-ald/prise-en-charge-ald-exonerante',
      sourceLabel: 'Ameli – Prise en charge en ALD exonérante',
    },
    {
      question: 'Cary facture-t-il la prise de sang ?',
      answer:
        'Les actes sont facturés par l’infirmier ou le laboratoire qui intervient, selon les règles de l’Assurance Maladie. Cary organise la demande : vous choisissez le soin, l’adresse et le créneau, et la demande est proposée aux professionnels partenaires disponibles dans votre secteur.',
    },
  ],
}

export default article
