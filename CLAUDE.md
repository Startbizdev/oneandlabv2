# Cary — consignes Claude Code

Les règles générales du projet sont dans `AGENTS.md` (chargé automatiquement). Ce fichier ajoute les outils propres à Claude Code.

## Tests Android : Android CLI + émulateur (à utiliser par défaut)

Pour tester l'app mobile sous Windows, utiliser **Android CLI** (plugin `android-cli` installé dans Claude Code) avec l'émulateur, avant tout build EAS. Un build EAS prend 15 à 30 min ; l'émulateur donne un retour en quelques minutes. EAS reste réservé aux versions envoyées sur les stores.

- Exécutable : `%USERPROFILE%\AppData\AndroidCLI\android.exe` (dans le PATH utilisateur : `android`). Statistiques coupées via `%USERPROFILE%\.androidrc` (`--no-metrics`).
- Émulateur : AVD `Cary_Pixel_8_API_35`, sur le port **5600** (série `emulator-5600`, attendu par `.cursor/rules/mobile-visual-qa-ios.mdc`). L'app `com.carybioapp.app` y est installée.
- Démarrage (fenêtre visible, carte NVIDIA) :
  `"%LOCALAPPDATA%\Android\Sdk\emulator\emulator.exe" -avd Cary_Pixel_8_API_35 -port 5600 -gpu host` (en arrière-plan), puis attendre `adb -s emulator-5600 shell getprop sys.boot_completed` = `1` (environ 25 s).
- Écran noir au démarrage : instantané corrompu. Arrêter (`adb -s emulator-5600 emu kill`) et relancer avec `-no-snapshot-load`. Le GPU est fixé à `host` dans `~/.android/avd/Cary_Pixel_8_API_35.avd/config.ini`.
- Lire l'écran : `android layout --device=emulator-5600 --flat` (arbre des éléments avec textes et coordonnées) plutôt que d'analyser une capture. Capture si besoin : `adb -s emulator-5600 exec-out screencap -p > capture.png`.
- Interagir : `android input` (gestes et touches sur les éléments), installer un APK : `android install`.
- Documentation Android officielle : `android docs`.
- Vrais téléphones à distance (`android device`, Android Device Streaming) : quota gratuit limité, au-delà payant. Seulement pour les vérifications importantes, et jamais sans accord de l'utilisateur.
- Ne jamais lancer `android auth` (connexion à un compte Google) sans accord de l'utilisateur.
