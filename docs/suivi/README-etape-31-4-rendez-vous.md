# Étape 31.4 : Rendez-vous

Plan : `docs/plan-refonte-affichage.md`, étape 4. Elle s'appuie sur le socle de l'étape 31.1.

## Pages concernées
Tous les rendez-vous (`/gestion/rendez-vous/`) et Rendez-vous d'orientation (`/gestion/orientation/rendez-vous/`).

## Ce qui change
- Les onglets de statut qui défilaient horizontalement sont remplacés par une barre unique, en temps réel :
  - recherche par nom, référence, téléphone ou e-mail ;
  - statut, avec le nombre de rendez-vous de chacun ;
  - période : toutes, à venir, passés.
- Mini-cartes « À confirmer », « Honorés », « Absents » et « Annulés » : elles filtrent en AJAX. « Aujourd'hui » et « Cette semaine » ouvrent l'agenda.
- Tableau en 4 colonnes : Personne (et référence), Date, Motif, Statut (avec « À replanifier » et « À attribuer »). Le mode et le responsable sont dans la modale.
- 30 lignes par page, pagination AJAX.
- La ligne ouvre la modale de traitement existante, rendue une fois pour tous les rendez-vous ; elle fonctionne donc aussi après une recherche.
- L'agenda n'est pas modifié.

## Fichiers
- `app/Views/gestion/rendez-vous.php` (section liste réécrite), `rendez-vous-liste.php` (nouveau)
- `app/Controllers/Gestion/RendezVousController.php` : `liste()` filtre et pagine ; les lignes sont servies avec `?liste=1` sur l'adresse de chaque page

## Contrôles
- Les pages Rendez-vous, Rendez-vous d'orientation et Agenda répondent sans erreur.
- La recherche « sarr » trouve le rendez-vous.
- La mini-carte « Honorés » filtre, puis libère le filtre au second clic.
- La ligne ouvre la modale de traitement.
- Robot : 288/288.
