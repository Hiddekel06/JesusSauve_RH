# Transcription Whisper (locale)

Les vocaux des témoignages sont transcrits sur le serveur avec
[faster-whisper](https://github.com/SYSTRAN/faster-whisper). Aucun audio n'est
envoyé à un service extérieur.

## Installation (une seule fois)

1. Installer **Python 3.10 ou plus** (Windows : python.org, cocher « Add to PATH »).
2. Créer un environnement dédié à la racine du projet et installer la dépendance :

   ```bash
   python -m venv scripts/whisper/.venv
   # Windows (passer par "python -m pip" : pip.exe peut être bloqué par Smart App Control)
   scripts\whisper\.venv\Scripts\python -m pip install -r scripts/whisper/requirements.txt
   # Linux
   scripts/whisper/.venv/bin/pip install -r scripts/whisper/requirements.txt
   ```

   faster-whisper embarque le décodage audio (PyAV) : pas besoin d'installer ffmpeg.

3. Indiquer ce Python dans `.env` :

   ```env
   # Windows
   # Windows : barres obliques "/" (les "\" entre guillemets cassent le fichier .env)
   WHISPER_PYTHON="C:/Mes projets/JesusSauve_RH/scripts/whisper/.venv/Scripts/python.exe"
   # Linux
   WHISPER_PYTHON=/var/www/jesussauve_rh/scripts/whisper/.venv/bin/python
   ```

4. Tester :

   ```bash
   scripts/whisper/.venv/Scripts/python scripts/whisper/transcribe.py --input un_vocal.opus --model small --language fr
   ```

   Le premier lancement télécharge le modèle (une fois), puis tout fonctionne hors ligne.

## Choisir le modèle (réglable dans l'application : Témoignages > Paramètres)

| Modèle    | Taille  | Qualité en français | Vitesse sur un CPU ordinaire     |
|-----------|---------|---------------------|----------------------------------|
| `base`    | ~150 Mo | correcte            | très rapide                      |
| `small`   | ~500 Mo | bonne (par défaut)  | ~ durée réelle de l'audio        |
| `medium`  | ~1,5 Go | très bonne          | 2 à 4 × la durée de l'audio      |
| `large-v3`| ~3 Go   | excellente          | lent sans carte graphique (GPU)  |

Avec ~20 témoignages par mois, `small` ou `medium` tient largement sur un CPU.
Avec une carte NVIDIA : `WHISPER_DEVICE=cuda` et `WHISPER_COMPUTE_TYPE=float16`.

## Fonctionnement

- La transcription tourne dans la file d'attente Laravel (`php artisan queue:work`,
  déjà lancé par `composer dev`).
- Le texte brut de Whisper est conservé tel quel ; la version corrigée à la main est
  enregistrée à part.
- En cas d'échec, l'erreur s'affiche sur la fiche du témoignage avec un bouton
  « Relancer la transcription ».
