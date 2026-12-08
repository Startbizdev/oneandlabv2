/** @type {import('expo/config').ExpoConfig} */
const { withAndroidManifest } = require('expo/config-plugins');
const appJson = require('./app.json');

const IS_DEV = process.env.APP_VARIANT === 'development';
const DEV_SCHEME = 'com.carybioapp.app.dev';

/** Liens universels cary.bio (QR des professionnels) : servis par le web, ouverts par l'app si installée. */
const UNIVERSAL_LINK_HOST = 'cary.bio';
const UNIVERSAL_LINK_PATH_PREFIXES = ['/qr/', '/pharmacie/', '/p/fiche/', '/p/avis/'];

const basePlugins = (appJson.expo.plugins ?? []).filter(
  (plugin) =>
    plugin !== 'expo-dev-client' &&
    !(Array.isArray(plugin) && plugin[0] === 'expo-dev-client'),
);

/** Store Android : téléphones uniquement (pas tablettes). */
function withPhoneOnlyAndroid(config) {
  return withAndroidManifest(config, (modConfig) => {
    modConfig.modResults.manifest['supports-screens'] = [
      {
        $: {
          'android:smallScreens': 'true',
          'android:normalScreens': 'true',
          'android:largeScreens': 'false',
          'android:xlargeScreens': 'false',
        },
      },
    ];
    return modConfig;
  });
}

module.exports = {
  expo: {
    ...appJson.expo,
    name: IS_DEV ? 'Cary Dev' : appJson.expo.name,
    slug: appJson.expo.slug,
    scheme: IS_DEV ? DEV_SCHEME : appJson.expo.scheme,
    extra: {
      ...appJson.expo.extra,
      eas: {
        projectId: '7aee15c6-b9f9-45ac-b30e-0577641fcb03',
      },
      appVariant: IS_DEV ? 'development' : 'production',
    },
    platforms: ['ios', 'android'],
    // Mises à jour à distance (EAS Update) : corrections JS publiées sans nouvelle version store.
    // runtimeVersion = version de l'app : une mise à jour ne vise que les builds de la même version (même code natif).
    runtimeVersion: { policy: 'appVersion' },
    updates: {
      url: 'https://u.expo.dev/7aee15c6-b9f9-45ac-b30e-0577641fcb03',
      // Téléchargée en arrière-plan au lancement, appliquée au lancement suivant : jamais d'attente à l'ouverture.
      checkAutomatically: 'ON_LOAD',
      fallbackToCacheTimeout: 0,
    },
    ios: {
      ...appJson.expo.ios,
      bundleIdentifier: IS_DEV ? 'com.carybioapp.app.dev' : appJson.expo.ios.bundleIdentifier,
      // Le site doit publier /.well-known/apple-app-site-association pour ce bundle (Team ID inclus).
      associatedDomains: [`applinks:${UNIVERSAL_LINK_HOST}`],
      infoPlist: {
        ...appJson.expo.ios.infoPlist,
        CFBundleDisplayName: IS_DEV ? 'Cary Dev' : appJson.expo.ios.infoPlist?.CFBundleDisplayName,
        ...(IS_DEV
          ? {
              NSLocalNetworkUsageDescription:
                'Cary Dev se connecte au serveur Metro sur votre réseau local pour charger le code JavaScript.',
              NSBonjourServices: ['_expo._tcp'],
            }
          : {}),
      },
    },
    android: {
      ...appJson.expo.android,
      package: IS_DEV ? 'com.carybioapp.app.dev' : appJson.expo.android.package,
      softwareKeyboardLayoutMode: 'resize',
      // Vérifié via /.well-known/assetlinks.json (empreinte SHA-256 de la clé de signature Play).
      intentFilters: [
        {
          action: 'VIEW',
          autoVerify: true,
          data: UNIVERSAL_LINK_PATH_PREFIXES.map((pathPrefix) => ({
            scheme: 'https',
            host: UNIVERSAL_LINK_HOST,
            pathPrefix,
          })),
          category: ['BROWSABLE', 'DEFAULT'],
        },
      ],
    },
    ...(IS_DEV
      ? {
          autolinking: {
            ios: {
              // Fix EAS dev client iOS : prebuilt XCFrameworks → dev launcher jamais invoqué
              // → "No script URL provided" (expo/expo#41751, docs prebuilt-expo-modules).
              buildFromSource: ['.*'],
            },
          },
        }
      : {}),
    plugins: [
      [
        'expo-dev-client',
        {
          // Doc Expo : "most-recent" tente de charger sans URL Metro → "No script URL provided".
          // "launcher" affiche toujours l'écran de connexion (Enter URL manually).
          // https://docs.expo.dev/versions/latest/sdk/dev-client/
          launchMode: IS_DEV ? 'launcher' : 'most-recent',
          ios: { launchMode: IS_DEV ? 'launcher' : 'most-recent' },
          android: { launchMode: IS_DEV ? 'launcher' : 'most-recent' },
          addGeneratedScheme: IS_DEV,
        },
      ],
      ...basePlugins,
      withPhoneOnlyAndroid,
      './plugins/with-phone-only-ios',
      './plugins/with-health-connect',
      'expo-iap',
      'expo-font',
      [
        'expo-build-properties',
        {
          android: {
            usesCleartextTraffic: true,
            minSdkVersion: 26,
          },
          ...(IS_DEV
            ? {
                buildReactNativeFromSource: true,
                ios: {
                  usePrecompiledModules: false,
                  buildReactNativeFromSource: true,
                },
              }
            : {}),
        },
      ],
      [
        'expo-location',
        {
          locationWhenInUsePermission:
            'Cary utilise votre position pour optimiser l’ordre de votre tournée, afficher les distances entre vos passages et trier les pharmacies les plus proches de vous.',
        },
      ],
    ],
  },
};
