import type { SeoEditorialArticle } from '../types'

const article: SeoEditorialArticle = {
  path: '/guides/resultats-prise-de-sang-delai',
  image: '/images/landing/pexels/guide-resultats.webp',
  category: 'Résultats',
  title: 'Résultats prise de sang : délai et réception | Cary',
  description:
    'Quand arrivent les résultats d’une prise de sang, comment les recevoir (laboratoire, médecin, espace patient, Mon espace santé) et qui les interprète.',
  keywords:
    'délai résultats prise de sang, résultats prise de sang combien de temps, recevoir résultats analyses, résultats analyses Mon espace santé, interpréter résultats prise de sang',
  breadcrumbs: [
    { name: 'Accueil', path: '/' },
    { name: 'Guides', path: '/guides' },
  ],
  sections: [
    {
      title: 'Combien de temps pour avoir les résultats d’une prise de sang ?',
      paragraphs: [
        'Pour les analyses courantes, les résultats sont généralement disponibles le jour même ou dans les 24 heures. Certaines analyses demandent plusieurs jours, et c’est le laboratoire qui peut vous donner le délai exact.',
        'Le réseau Inovie classe parmi les analyses de routine, souvent rendues dans la journée ou sous 24 heures, la glycémie, le cholestérol, les triglycérides, la numération formule sanguine (NFS) et les bilans hépatique, rénal et thyroïdien. Biogroup indique également que les résultats arrivent classiquement le jour même.',
        'Cerballiance précise que le délai dépend des examens et qu’il vous est communiqué à l’enregistrement du dossier ou lors du prélèvement.',
      ],
    },
    {
      title: 'Quelles analyses prennent plus de temps ?',
      paragraphs: [
        'Les analyses microbiologiques, les examens spécialisés et ceux envoyés à un laboratoire de référence demandent plus de temps. Comptez alors plusieurs jours.',
        'Selon Inovie, un examen cytobactériologique des urines (ECBU) demande généralement 24 à 72 heures, car il faut identifier les bactéries et parfois réaliser un antibiogramme. Les recherches de bactéries, de levures ou de champignons reposent sur une culture qui peut durer plusieurs jours. Les analyses génétiques, certains dosages hormonaux et examens immunologiques spécialisés peuvent aussi prendre plusieurs jours.',
        'Si vos résultats sont attendus pour une consultation, faites la prise de sang plusieurs jours avant, comme le recommande Inovie. Avec Cary, choisissez un créneau en conséquence au moment de la réservation.',
      ],
    },
    {
      title: 'Comment reçoit-on ses résultats ?',
      paragraphs: [
        'Le laboratoire diffuse les résultats après leur validation par un biologiste, le plus souvent par internet sur un serveur sécurisé, et en envoie un exemplaire au médecin prescripteur. Vous pouvez aussi les demander par courrier ou les retirer au laboratoire.',
        'Inovie décrit trois modes de réception : par internet avec un e-mail qui prévient de leur disponibilité, par courrier à votre demande, ou au laboratoire. Biogroup précise qu’un envoi postal ajoute 2 à 3 jours après la validation du dossier.',
        'Pour une prise de sang organisée avec Cary, les résultats suivent le circuit habituel du laboratoire qui réalise les analyses. Le laboratoire peut aussi les déposer dans votre espace Cary.',
      ],
    },
    {
      title: 'Les résultats arrivent-ils dans Mon espace santé ?',
      paragraphs: [
        'Ils peuvent y être ajoutés. Mon espace santé, le service public de l’Assurance Maladie et du ministère de la Santé, permet de retrouver en un seul endroit ses résultats d’examens, que les professionnels qui vous suivent peuvent alimenter.',
        'Selon ameli.fr, le dossier médical de Mon espace santé rassemble traitements, résultats d’examens, comptes rendus et ordonnances. Vous pouvez aussi y ajouter vous-même vos résultats de biologie. La présence d’un résultat dépend donc du laboratoire et de ses outils : si vous ne le voyez pas, demandez au laboratoire.',
      ],
    },
    {
      title: 'Qui interprète les résultats ?',
      paragraphs: [
        'C’est votre médecin prescripteur qui interprète les résultats au regard de votre situation et décide de la suite. Les biologistes du laboratoire peuvent aussi répondre à vos questions sur le compte rendu.',
        'Biogroup indique que ses biologistes peuvent expliquer les résultats en toute confidentialité, et que le médecin prescripteur est systématiquement prévenu en cas d’anomalie importante. S’il n’est pas joignable, le laboratoire vous contacte pour vous indiquer la conduite à tenir.',
        'Ne tirez pas de conclusion seul d’un compte rendu et ne modifiez pas un traitement sans avis médical. Cary n’interprète pas les résultats et ne remplace ni le médecin ni le laboratoire.',
      ],
    },
    {
      title: 'Je n’ai pas reçu mes résultats : que faire ?',
      paragraphs: [
        'Si le délai indiqué par le laboratoire est dépassé, vérifiez vos e-mails, y compris les indésirables, puis contactez directement le laboratoire. Lui seul peut vous dire où en sont les analyses.',
        'Cerballiance conseille de vérifier l’adresse e-mail associée à votre espace patient et de contacter le laboratoire si rien n’arrive. Préparez votre nom, votre date de naissance et la date du prélèvement pour faciliter la recherche.',
      ],
    },
    {
      title: 'Sources',
      paragraphs: [
        'Inovie – Combien de temps faut-il pour obtenir les résultats d’une prise de sang ? – https://inovie.fr/faq/delai-resultats-prise-de-sang/',
        'Inovie – Quand et comment vais-je recevoir mes résultats ? – https://inovie.fr/faq/quand-et-comment-vais-je-recevoir-mes-resultats/',
        'Cerballiance – Quel est le délai d’obtention de mes résultats d’examens ? – https://www.cerballiance.fr/fr/faq/vos-resultats-dexamens/quel-est-le-delai-dobtention-de-mes-resultats-dexamens',
        'Biogroup – Foire aux questions patients – https://biogroup.fr/patients/foire-aux-questions/',
        'Ameli – Mon espace santé, un carnet de santé numérique et sécurisé – https://www.ameli.fr/assure/sante/mon-espace-sante/mon-espace-sante-carnet-sante-numerique',
        'Ameli – Mon espace santé pour les laboratoires – https://www.ameli.fr/laboratoire-danalyses-medicales/exercice-liberal/dmp-et-mon-espace-sante/mon-espace-sante/mon-espace-sante-espace-numerique-patients',
      ],
    },
  ],
  faq: [
    {
      question: 'Combien de temps pour les résultats d’une prise de sang classique ?',
      answer:
        'Généralement le jour même ou sous 24 heures pour les analyses courantes comme la NFS, la glycémie ou le cholestérol. Le laboratoire vous indique le délai pour vos analyses.',
      sourceUrl: 'https://inovie.fr/faq/delai-resultats-prise-de-sang/',
      sourceLabel: 'Inovie – Délai des résultats d’une prise de sang',
    },
    {
      question: 'Combien de temps pour un ECBU ?',
      answer:
        'Généralement entre 24 et 72 heures, le temps d’identifier d’éventuelles bactéries et, si besoin, de réaliser un antibiogramme.',
      sourceUrl: 'https://inovie.fr/faq/delai-resultats-prise-de-sang/',
      sourceLabel: 'Inovie – Délai des résultats d’une prise de sang',
    },
    {
      question: 'Mon médecin reçoit-il mes résultats ?',
      answer:
        'Oui. Le laboratoire transmet un exemplaire du compte rendu au médecin prescripteur, par voie électronique sécurisée ou par courrier.',
      sourceUrl: 'https://inovie.fr/faq/quand-et-comment-vais-je-recevoir-mes-resultats/',
      sourceLabel: 'Inovie – Réception des résultats',
    },
    {
      question: 'Puis-je retrouver mes résultats dans Mon espace santé ?',
      answer:
        'Oui, s’ils y ont été ajoutés par un professionnel ou par vous-même : le dossier médical de Mon espace santé rassemble notamment les résultats d’examens. Sinon, demandez-les au laboratoire.',
      sourceUrl:
        'https://www.ameli.fr/assure/sante/mon-espace-sante/mon-espace-sante-carnet-sante-numerique',
      sourceLabel: 'Ameli – Mon espace santé',
    },
    {
      question: 'Le laboratoire peut-il m’expliquer mes résultats ?',
      answer:
        'Oui, les biologistes peuvent répondre à vos questions. L’interprétation dans votre situation et la décision de la suite reviennent à votre médecin prescripteur.',
      sourceUrl: 'https://biogroup.fr/patients/foire-aux-questions/',
      sourceLabel: 'Biogroup – Foire aux questions patients',
    },
  ],
}

export default article
