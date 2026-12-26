## Nouveautés

Vous trouverez ici les diverses nouveautés à propos du site réservation du RAPCS. Les suggestions sont les bienvenues auprès de
[Éric Vyncke](mobile_profile.php?displayed_id=62) et [Patrick Reginster](mobile_profile.php?displayed_id=66).

## Décembre 2026

- le calendrier <i class="bi bi-calendar3"></i> a une fréquence de rafraîchissement de 15 minutes. Le lien _webcal:_ est à copier depuis le menu _Réservations_ (bouton de droite: copier le lien) et à coller dans votre application calendrier/mail comme calendrier Internet (il faut parfois remplacer _webcal:_ par _https_)
- lors d'une réservation, l'email reçu est maintenant une invitation calendrier Gmail/Outlook
- hélas, Skeyes a retiré la porte d'accès au METAR automatique de EBSP, plus de METAR affiché
- consentement pour l'utilisation de cookies optionelles (Matomo pour suivi des statistiques et optimisations) via <i class="bi bi-shield-check"></i>_Gérer mes cookies_.

## Octobre 2026

- migration du site public vers Wordpress au lieu de Joomla et changement de serveur

## Septembre 2026

- ajout d'un agent AI *MCP* que vous pouvez ajouter dans vos outils AI comme connecteur ou agent. L'authentification se fait pour l'instant en clair au lieu de OAuth, donc, l'URL à entrer dans vos outils AI est https://www.spa-aviation.be/resa/mcp-agent/api.php suivi de *?username=_votreidentifiant_&password=_votremotdepasse_* ou si votre outil AI le supporte entrer simplement votre identifiant et mot de passe. L'agent AI connaît les réservations, les membres, la météo, ...

## Avril 2026

- en absence d'information sur la station automatique METAR quant aux nuages, le fameux `// VV///`, le plafond 'théorique' est calculé via l'humidité relative (via l'écart entre la température et le point de rosée), si ce plafond théorique est > 2000 ft, alors les conditions météo sont supposée être 'TVMC' (theorical VMC) et l'affichage du METAR devient vert foncé.

## Mars 2026

- dans le folio, si c'est d'application, il est mentionné 'PASSENGER' au lieu de 'SELF'
- lors de l'entrée des compteurs après un vol, un avertissement est affiché si vous n'utilisez pas une réservation existante pour entrer ces compteurs

## Février 2026

- le site est aussi disponible en tant qu'application (donc sur votre écran de départ sur smartphone, votre Dock sur MacOs, votre menu Démarrer sous Windows, ...) car il est supporté maintenant en tant que Progressive Web Application (PWA). Comment faire pour l'installer ?
   - Chrome: cliquer sur l'icone télécharger à droite de la barre d'adresse
   - Safari: soit Fichier/Ajouter au Dock soit l'icone partager et 'Ajouter au Dock' ou 'Ajouter à l'écran d'acceuil'
- présentations plus lisibles des [Documents <span class="bi bi-download"></span>](https://www.spa-aviation.be/resa/mobile_documents.php)

## Janvier 2026

- plusieurs tables peuvent être triées en cliquant sur l'intitulé d'une colonne, il est aussi possible d'afficher que certaines lignes via la case "Rechercher" au dessus de la table.

## Décembre 2025

- il est possible de se connecter avec votre compte Facebook, Google, ou LinkedIn *si*
    - votre adresse email sur le site du club est identique à l'adresse email de votre compte Facebook ou Google (par exemple une adresse email @gmail.com) *ou*
    - vous avez lié vos comptes du club et Facebook & Facebook en allant sur votre profil [<i class="bi bi-person"></i> votre nom -> <i class="bi bi-person-circle"></i> Mon profil](https://www.spa-aviation.be/resa/mobile_profile.php), partie _Réseaux Sociaux_ et avez cliqué sur <span class="btn btn-primary"><i class="bi bi-facebook"></i> liant mon compte Facebook</span> et idem pour Google.
- dans le carnet de vol [<i class="bi bi-person"></i> votre nom -> <i class="bi bi-journals"></i> Mon carnet de vol](https://www.spa-aviation.be/resa/mobile_mylog.php) il est possible de choisir la période des 12 mois utilisée pour la prorogation de votre SEP.

## Novembre 2025

- il est possible de voir les réservations d'un jour sous forme de listes condensées (triées par avion ou par heure), de voir les détails d'une réservation voire de la modifier en cliquant sur une ligne, il est aussi possible de réserver un avion. C'est spécialement prévu pour les petits écrans et c'est [Réservation -> <i class="bi bi-airplane"></i> Toutes les réservations par avion (smartphone)](https://www.spa-aviation.be/resa/mobile_resa_by_plane.php).
- en plus de pouvoir appeler un membre sur son téléphone en cliquant sur l'icône téléphone <i class="bi bi-telephone-fill"></i>, il est aussi possible de lui envoyer un message WhatsApp via l'icône <i class="bi bi-whatsapp"></i> (disponible sur les pages réservations, profil, ...).
- il est possible de consulter directement la plupart des documents (sous format PDF) du club via l'option [Documents<i class="bi bi-download"></i>](mobile_documents.php).
- lors d'une réservation, il n'est plus nécessaire d'entrer la durée prévue pour le vol.
- ajout de la webcam de la SOWAER dans la liste des streamings.

## Octobre 2025

- lors de l'entrée des masses dans le devis masse et centrage ([Avions -> Masse et Centrage](mobile_wnb.php)), il est possible d'utiliser des formules genre <span class="font-monospace">"75+60"</span> pour additionner deux masses de 75 et 60 kg.

## Septembre 2025

- ajout de cette page 'nouveautés'.
- les pages des avions ([Avions -> OO-ALD](mobile_plane.php?plane=OO-ALD) par exemple) ont plusieurs photos qui peuvent être glissées (_swiped_).
- las pages des avions ([Avions -> OO-ALE](mobile_plane.php?plane=OO-ALE) par exemple) via <i class="bi bi-calculator"></i> ont la possibilité de calculer les performances des avions au décollage et aterrissage en fonction de la température, du vent, de la pression atmosphérique, ... Ce calcul des performances est aussi disponible via [Avions -> Performances](mobile_performance.php).
- pour les réservations sur petits écrans (genre smartphone), il est plus simple d'utiliser la version tabulaire du calendrier des réservation via [Réservations -> Toutes les réservations (smartphone)](mobile_today.php). Cette page permet d'afficher les détails de toutes les réservations, d'annuler les vôtres, et d'entrer les compteurs.
- téléchargement des cartes Jeppenssen via [Aéroport -> Jeppenssen Charts](https://www.spa-aviation.be/airports/tripkits/JeppesenBelgium_31-08-2025.pdf) (via la license officielle du club).
- liste des aéroports proches ainsi qu'un lien vers leur cartes Jeppensen via [Aéroport -> Résumé aéroports](mobile_airports.php) et un clic sur le code OACI de l'aéroport.
- ajout optionel mais recommandé d'un contact alternatif dans votre [profil](mobile_profile.php) (via le menu déroulant en haut à droite via votre nom).
- affiche un "Loading" pendant l'accès à la page d'introduction des compteurs.

## Août 2025

- la page [Aéroport -> Départ](mobile_dept_board.php) affiche les vols dont le départ était prévu jusqu'à 30 minutes dans le passé en gris.
- les pages par avions (par exemple, [Avions -> OO-APV](mobile_plane.php?plane=OO-APV)) affichent le type d'alimentation disponible (par exemple, USB-C <i class="bi bi-usb-c"></i> ou allume-cigare <i class="bi bi-plug-fill"></i>).
- ajout des pages [À propos -> Aide](mobile_help.php) dans le menu "À propos".
