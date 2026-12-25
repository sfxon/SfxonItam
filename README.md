# 🖥️ IT Asset Management (ITAM)

Manage your hardware and software licenses - self-hosted, open source, and fully under your control. No vendor lock-in, no third-party logins.

ITAM is a Nextcloud extension designed for **SMEs** and self-hosters who need a lightweight,
GDPR-compliant and privacy-first alternative to expensive enterprise asset management tools.

## About ITAM

* 🖥️ **Device management** - Track and organize your hardware assets.
* 🔑 **License management** - Keep control of your software licenses.
* 🔒 **Data Sovereignty** - Your data stays on your infrastructure.
* 📦 **MIT Licensed** - Free to use, forever.
* 🌍 Made in Germany - **built for the world.**

Follow the developer for news and updates: https://bsky.app/profile/eska1000.bsky.social


## Impressions

Device-List View in Light Mode:

<img alt="IT-Asset-Management - Device List View" src="https://github.com/user-attachments/assets/7776981c-8e5f-403b-8719-463a43a21843" /><br><br>

Full Dark Mode Support:

<img alt="IT-Asset-Management - Device List View in Dark Mode" src="https://github.com/user-attachments/assets/1946c652-8f06-4311-8641-45ce03446bb7" /><br><br>

Editor:

<img alt="IT-Asset-Management - Device Editor Fullscreen" src="https://github.com/user-attachments/assets/2b59c5e1-53af-4a88-9cd5-76a210b5f95a" /><br><br>

## Roadmap

* Device Entität umsetzen:
    - ✅ Übersichts-Seite für die Geräte umsetzen:
        - ✅ Tabelle Element für Element in einzelne wiederverwendbare Module aufteilen.
            - ✅ Tabelle insgesamt in neues Modul auslagern.
            - ✅ Tabellenkopf in eigene Komponente auslagern.
            - ✅ Tabellen-Body in eigene Komponente auslagern.
            - ✅ Tabellenspalte (Zelle) in eigene Komponente auslagern.
        - ✅ Pagination in eigene Komponente auslagern
        - ✅ Alte Elemente in VueJs entfernen, die aktuell noch als Referenz enthalten sind.
        - ✅ Action-Spalte hinzufügen.
    - ✅ Detail-Seite erstellen zum Anlegen und Bearbeiten
        - ✅ Eingaben prüfen
            - ✅ Erste Version der Eingabeprüfung umsetzen.
            - ✅ Frontend-Ausgabe von Fehlern beim Speichern umsetzen.
        - ✅ Ausgaben escapen -> ist nicht notwendig, so lange wir nicht mit v-html binden. Vue escaped die anderen Werte automatisch.
        - ✅ Alle Werte hinzufügen (Entitäten, "normale" Felder)
    - ✅ Controller
    - ✅ View
    - ✅ Speicher Aktion hinzufügen.
    - ✅ Einträge bearbeiten.
        - ✅ Füge Erfolgsmeldung hinzu, die angezeigt wird, wenn das Speichern erfolgreich war.
        - ✅ Es gibt offenbar einen Fehler mit dem Purchase Date. Es wurde weder geladen, noch richtig gespeichert.
    - ✅ Einträge löschen.
    - ✅ Entität in Datenbank erstellen.
    - ✅ Button "Neu" hinzufügen.
    - ✅ Paginierung funktioniert noch nicht.
    - ✅ Spaltensortierung funktioniert außer der des Namens noch nicht.
    - ✅ Vue.app umbenennen in DeviceList.vue.
    - ✅ Code für die nächsten Entitäten besser abstrahieren.
        - ✅ Beim Löschen eines Eintrages keinen nativen Dialog anzeigen, sondern stattdessen ein Overlay. Sonst kann man das umgehen - was kritische Ergebnisse haben kann.
        - ✅ Logik aus der DeviceList auslagern in eine Klasse Device, die dynamisch auf den Daten arbeitet.
        - ✅ Logik aus DeviceEditor ebenfalls auslagern in die Klasse Device. Das sollte die zentrale Klasse dafür werden.+
        - ✅ Denkbar ist jetzt noch eine Klasse DeviceApi oder ähnliches, welche die API-Logik noch etwas herauszieht, damit man schönen sauberen Code hat. Dann sollte es erstmal genug sein.
    - ✅ Geräte-Liste durchsuchbar und filterbar machen.
        - ✅ Geräteliste filterbar machen.
            - ✅ Eigene Komponente erstellen: SfxonFilterBar
            - Teilkomponenten dafür erstellen:
                - ✅ 1. Filter für Text-Felder / Number-Felder SfxonFilterFieldText
                - ✅ 2. Filter für Datum (von bis, mit Datum-Selector) SfxonFilterFieldDate
                - ✅ 3. Filter für Entitäten SfxonFilterFieldEntity
                    ✅ -> verwende hierzu Dropdown-Listen mit denen sich alle Werte von Entitäten auswählen lassen.
                    ✅ > unten drunter die aktuell ausgewählten Werte
                    ✅ -> Aktualisieren-Button
            - ✅ Controller: Filtereinstellungen entgegennehmen und Ergebnis filtern / suchen.
            - ✅ Filter für Standort hinzufügen (doppelte Tiefe)
            - ✅ Filter für Geräte-Typ-Hersteller hinzufügen (doppelte Tiefe)
            - ✅ Menge hinzufügen
            - ✅ Filter für Menge hinzufügen; 3 Felder: von, bis und Mengen-Einheit
            - ✅ Bild hinzufügen
            - ✅ QR-Code Generator hinzufügen (https://github.com/kazuhikoarase/qrcode-generator, by Kazuhiko Arase (https://github.com/kazuhikoarase))
                - ✅ Add it to the the editor.
                - ✅ Add it to the list view.
            - ✅ Add Image preview and qr code preview to the list.
            - ✅ Add Image and Qr Code Popup, that opens, when an image or qr code is clicked in the list. Should close on next left click in free room, for easy handling. But should also show a close button, just to indicate, it can be closed.
            - ✅ Make Elements in list clickable:
                - ✅ a) Every elements text should lead to the detail page, but as a link, so it can be opened in a new tab by clicking the middle mouse button.
                - b) ✅ Behind related entities i would like to have the forward button, that directly leads to the entities edit page, as a link, so that it can be opened in a new tab with a click on the middle mouse button.
                    b.I) ✅ Added to DeviceStatus.
                    b.II) ✅ Add to all the other related entities.
            - ✅ Barcodes hinzufügen, Schema: DEV-JP001 oder LIC-623498-23434-sdj.
                - ✅ Add it to the editor.
                - ✅ Add it to the list.
                - ✅ Add barcode preview to the list.
                - ✅ Add barcode popup to the list.
            - ✅ Geräte-Editor Darstellung optimieren. Mehrspaltig, wo möglich. Bild und QR-Code nach rechts. Inspiration bei Xanario holen - die haben imho den besten Editor für sowas gebaut (Übersichtlichkeit): https://www.xanario.de/naehere-informationen-software/ct-314.html.
    - ✅ Make Device Editor Page more responsive ready. It should be easy to use on mobile devices, too.

    - ✅ Refactor the handling of related entities.
        - ✅ Make it possible, to give a list of related entities to the api endpoint.
        - ✅ Search given related entities by an id mapping, but after the main entity has been loaded.
        - ✅ Make it usable for lists of data from the beginning. Group foreign entities' id's and search them in a single query with "IN".
        - ✅ When opening dropdowns, the dropdown should load additional entries for selection. Also the dropdown should update contents by "search" -> so the results update, when you limit the shown data.
        - ✅ When opening the dropdown without a search term, it should load 20 entries from the db first.
            - ✅ The one, that is currently active should stay in there, too.
            -> ✅ This makes the workflow for every user a little bit faster.
            -> ✅ Decided to already load on hover. This makes the transition even smoother.
            -> ✅ There is still room for improvement, but I am at a sweet spot now.
        - ✅ Make loading of sub-sub data possible. For example the Position dropdown should also load it's locations.
            - ✅ In the frontend, the position dropdown then should put their text together with this loaded information- not already in the backend.
            -> ✅ this means: Prefix the Position with the location, as it has been before.
            -> ✅ so it is not longer "Fest zugeordnet", instead it is: Mobile - Fest zugeordnet.
        - ✅ Add a button [+] to the entity dropdowns.
            - ✅ Open a popup, when the + button is clicked with minimum input.
            - ✅ Dynamically generate input fields in the popup. The definition comes from an array, that defines the input fields, that should be visible.
            - ✅ Move the definition for the fields to the EntityMappers. At some points, we'd have to define them anyway. So we have them re-usable.
            - ✅ Create the values for the editor dynamically. The prior defined entityDefinitions are used, to archive that. Only display the fields, that are marked with requiredOnCreate in the editor, to keep the forms small and functionable.
            - ✅ Let the user input values.
            - ✅ Implement save action for entities.
            - ✅ Clear the editor fields for the editor (that was used to add a new entry for an entity), when the save function was successful and close the editor.
            - ✅ Set the button to "Processing" and disable it while saving—so that the user sees that something is happening and does not click it multiple times accidentally.
            - ✅ Handle success messages.
                - ✅ Adjust the design of the success element (ReDesign).
            - ✅ Handle errors on saving: Show error message and highlite fields with input errors.
                - ✅ Add a general error message.
                - ✅ Adjust the design of the error bars.
            - ✅ Select the created entity in the dropdown as current value.
            - ✅ Add a keyboard shortcut, to open the "add new entity" dialog for users, that only navigate with keyboard (Alt+N).
            - Add functionality to all the other entity fields.
                - ✅ Add getFieldDefinition to every entity.
                - ✅ Remove custom fields entity from device.
                - ✅ Implement the new functionality  that was implemented in QuantityUnitMapper into the other entity mappers.
                - ✅ Implement new functionality from QuantityValidator into the other validators.
                - ✅ Implement new functionality from QuantityController into the other entity controllers.
                - ✅ Implement new functionality from QuantityUnitService into the other services.
                - ✅ Let device entities detail page also load the other entities field definitions and hand them by the template over to vuejs.
                - ✅ Implement entity modals in deviceEditor.vue.
                - ✅ Check, if our "unique" tests in the validators (findByName, findByEmail) are working case-insensitive. They are working case sensitive. I change this behaviour for this fields: ItamUser.email, Position.name, DeviceStatus.name, DeviceType.name, Merchant.name, but not for Quantity Unit, since in Quantity Unit there might be a use to accept a minor a and a major A.
                - ✅ Fix the design of the general error message for the device editor view.
                - ✅ Fix layout of label and field alignment on errournous rows in the editor.
            - ✅ Externalise entity dialog as custom component, and keep only the config variables and functions which have custom functionality in the device editor component.
            - ✅ Fix a bug that occures, when the entity editor is loading, but some related entities are set to null (no value was selected for them beforehand).
            - ✅ When an related entity is not set, when the editor is loaded, a new entity that was created by the modal is not added to the dropdown field.
            - ✅ On Creation there should be three buttons: a) Save & New, b) Save & Back (to listview), c) Save.
        - ✅ Some of the boxes have different border radius. Fix that.

    * ✅ Device Entity custom Fields:
        Moved it a little further > maybe I get some feedback on the planning in the nextcloud forum:
        https://help.nextcloud.com/t/morphing-database-tables-vs-json-vs-eav-model/245588

        - ✅ Integrate Custom-Fields in DeviceEditor.
            The editor is a little different to the other ones. It lists the groups, but the groups are not extendable,
            also they come with a database table/entity definition. The groups define, to which entity a custom field belongs.
            You have first to select a group -> which leads to the fields page, where you can CRUD the different fields.
            There are also internal fields, that are already defined, which are not editable,
            but they are here for completeness. Maybe at a later point in time, we render only from what this data setup -
            to have an integrated and common system. Sounds crazy, but is actually pretty nice, I imagine.

            - ✅ Add migrations
                a) ✅ sfxon_custom_field_group

                b) ✅ sfxon_custom_field
                    * id BIGINT
                    * sfxon_custom_field_group_id BIGINT FK
                    * technical_name (VARCHAR 32)
                    * name (VARCHAR 300)
                    * type (VARCHAR 16)
                    * position (int 11)
                    * options (LONGTEXT, JSON)
                    * editable (BOOL)
                    * validation (JSON, LONGTEXT, null)
                    * comment
            - ✅ Add entity class CustomField.php
            - ✅ Add entity mapper CustomFieldMapper.php
            - ✅ Add Controller CustomFieldController.php
            - ✅ Add Service CustomFieldService.php
            - ✅ Add template templates/custom-field/list.php
            - ✅ Add template templates/custom-field/editor.php
            - ✅ Add vuejs listing
            - ✅ Add vuejs editor
            - ✅ Add creation of real custom fields in database.
            - ✅ Add save function for the custom field entity.
              (This is implemented, so it first creates the column, and then saves the metadata. This is the more secure way, if something breaks.)
            - ✅ On update let users only save changes to the name, the position and the comment. Technical Name and Type must be readonly.
            - ✅ On update let users also save the editable value and the validate values.
            - ✅ In the customField Groups List View, make it more visible, that this is the group select, and let user select a group by clicking on it's name. Maybe orientate on customField Menus in Shopware.
            - ✅ In the cutomField List View, make it more visible, that this fields are part of a group, and what that group is.
            - ✅ Add delete function to delete a custom field.
            - Add additional field types.
                - ✅ text (VARCHAR)
                - ✅ DECIMAL
                    - ✅ Implement generally.
                    - ✅ When editing an existing field, the length for the both fields should not be changeable.
                    - ✅ When editing an existing field, the dropdown for choosing a type should not be changeable.
                    - ✅ Add a "required" option.
                - ✅ INTEGER
                - ✅ BOOL
                - ✅ FILE
                - ✅ LONGTEXT
                - ✅ DATE
                - ✅ DATETIME
                - ✅ FOREGIN_KEY
                    - ✅ Add general logic for the foreign key functionality.
                    - ✅ Show options, when the foreign key custom field is loaded, let them be editable.
                    - ✅ Make label elements sortable.
                    - ✅ Make a better label composition input section.
                    - ✅ Debug, test.
            - Add custom fields to the device editor view.
                - ✅ Show custom fields in device editor.
                - ✅ Show different custom field types.
                - ✅ Make custom field values saveable in editor.
                - ✅ Load saved values for custom fields.

    - ✅ Optimize data loading in device list view.

    - ✅ List views: The filter dropdowns should be loaded lazy, not all after the load and not with full data. Use same strategy as for dropdowns on the device detail page.

    - ✅ Add a results per page dropdown/input, so we can also show 100 results or 1000 results on one page.

    - ✅ Take over breadcrumb to device list: https://nextcloud-vue-components.netlify.app/#/Components/NcBreadcrumbs?id=ncbreadcrumb. It is used for example for Custom Fields. In that next step, I will automatically take it over for the other list views.

    - ✅ Take over new functionality for detail page to all other editor pages..
        - ✅ Build an editor.module.css and import it on every editor page. That way, I can use general stylings for that pages.
        - ✅ Create SfxonEditorFormInput component, to wrap common layout and logic for repeating fields. This improves code quality.
        - ✅ Create SfxonEditorFormEntitySelect component.
        - ✅ Create SfxonEditorFormTextarea component.
        - ✅ Create SfxonEditorFormDate component.
        - ✅ Implement style, new fields and functionality on all the other editor views.

    - ✅ Add a menu to the device list that allows users to change the column order, and select which columns are displayed.
    - ✅ Make the device list sortable by entity name.

    * Take over device loading optimization from device list view to other entities.
        - ✅ Entity: DeviceStatus
        - ✅ Entity: ItamUser
        - ✅ Entity: Position
        - ✅ After doing DeviceStatus, ItamUser and Position, take a comparison of these three and Device. Build an Abstract, that takes out the overlapping functionality, to reduce code duplication.
        - ✅ Show custom fields in listings.
        - ✅ In the save method of the Controller for Device, the validation part for the custom fields is missing. Take a deeper look at it and fix this.
        - Enhance the validation logic for all fields.
            - ✅ Device
            - ✅ Other entities.
        - ✅ When a custom field has been added and some of the options are edited, the changes cannot be saved, because the validator says, that this custom field already exists.
        - ✅ Do not redirect, when data is created over the different entities.

* ✅ Add purchase/sale
    Individual devices or licenses can be purchased or sold through a purchase/sale transaction.
    Essentially, this models the entire product lifecycle.
    For all types, the required documents can be attached: quotation, invoice, delivery note, additional documents (e.g. credit note, cancellation, license information, contract, etc.).
    An important  insight in the design process was, that purchases are rarely made individually; instead, they are typically made in batches.
    Taken that into account, it becomes clear that it is important that users must be able to assign a purchase to multiple devices easily. All devices associated with a purchase or sale already reference the relevant documents. There is no need to maintain the same documents multiple times.
    This concept is more elegant than having to manually assign these properties to every individual document.
    PurchaseDate and Merchant need to be extracted and moved into these entities. InvoiceNumber and other numbers belong to their according documents.

* ✅ Integrate icons for device types
    - These should also be displayable within the device ListView, or shown by default in place of the device images.

* ✅ Fix all texts and translations.

* ✅ Add number-range generator, for example used for the names of the devices.
    - The number-range generator will be assigned to the "device_type" entity (there you can select, which number generator you want to use).
      With that solution, some device types can share the same number-range. For example one might want to have the same number-range for laptops and desktop pcs. With this kind of generator, this is possible.
      The dialog to create a number-range should check, if one is using the same prefix. Numbers should not be allowed at the
      end or the beginning of a prefix, to not get in trouble with overlapping number ranges.
      For example DEKA0[001] might get in trouble with DEKA[0001] as a final number, because DEKA0001 === DEKA0001.

* ✅ Rechte-Verwaltung integrieren. Die Bestandteile dürfen nur mit der notwendigen Berechtigung verwendet werden dürfen.
  Hierbei ist zu beachten, dass wir aktuell alles mit RequiresAdmin geflaggt haben. Das bedeutet, dass Backend User ohne Admin-Recht
  grundsätzlich nicht auf die Module zugreifen dürfen. Das ist ein Design Fehler und muss behoben werden.

* File Management (Images, Documents, etc)
  Files shoudl belong to the app, not to a certain user.
  The nextcloud system does not bring this opportunities, so we'd have to create them.
  The files have to be put in the App-Datafolder (IAppData).
  It's not the most intuitive thing, and we might have to find a way, to share them with regulare file storage from there. At least this would be the most wanted way.
  The most interesting part about this is: One of my initial decisions to choose nextcloud was, that the platform should already have features for file management and upload. It's a little bit ironic.
  This way, it is more bullet proof from sight of the app: The app desides, who is able to see a document, according to it's rights management.
  This fixes several points:
    - All users with the correct rights see the documents. They don't have to share one or multiple groups.
    - If a user or group is getting deleted, the files are still there.

* Integrate license management.

* Use colored badges, for example, to indicate device status. Use colored dots in
  places where a badge cannot or will not be displayed directly.

* Improve the menu bar on the left:
    - Certain links should use the same colors that we have elsewhere on the website, ensuring consistency in our UX.

    - Add an icon to the "Areas" and "Master Data" sections (positioned to the right of the text, right-aligned). Clicking this icon should toggle a bar at the top of the view, which displays icons for quick access.
    When this bar is active, the "New" button for each individual page should shift to the top so that it remains accessible at all times.
    This may require extracting this element into a separate component and creating a dedicated component for the top bar.
    The design should be inspired by Xanario—they have a great-looking, colorful menu at the top of their admin interface (see their screenshots).
    Perhaps it could even be designed to cycle through states with successive clicks: pin to the top, pin to the bottom, or don't pin at all. A paperclip icon would be perfect for this—click once to activate, click again to flip it (for the bottom position), and click a third time to deactivate. Pure UX genius! Hahaha. :D

    - The preview images in the device list should now only be displayed when hovering. Once the hover state ends, the preview image should no longer be shown.

* Debug Light Mode and Dark Mode.

* Optimize UX - make it a little bit more gamy. Get inspiration from games: https://www.youtube.com/watch?v=NWOUna4fSEI

* ✅ Alle weiteren Entitäten umsetzen:
    - ✅ Location
    - ✅ Position
    - ✅ Manufacturer/Hersteller
    - ✅ DeviceType
    - ✅ User: Benutzer werden erstmal "normale" Entität. Wir verwenden also nicht weiterhin die Benutzer von Nextcloud. Diese sollten dem Login vorbehalten bleiben (Design-Entscheidung).
    - ✅ Verkäufer (Merchant)

* ✅ DeviceStatus Entität umsetzen
    - ✅ Entität in Datenbank erstellen
    - ✅ Menüpunkt zum Verwalten von DeviceStati hinzufügen (verlinkt auf die Liste)
    - ✅ Liste darstellen
    - ✅ Button "Neu" hinzufügen
    - ✅ Einträge verwalten (CRUD)
    - ✅ nur Löschen, wenn ein Status nicht mehr in Device verwendet wird.
    - ✅ DeviceStatus in den Menüpunkten zum Verwalten von Geräten (Device) hinzufügen.

* Add Feature: Users should be able to configure, which fields are required fields.
    - At least the Name of device should be always required and unique!
    - A system check on loading should validate, that a required value is not hidden by access rights management.
      If it is, a message should communicate this, and the save functionality should be blocked optically in the view and technically in the controller.

* DeviceEditor: Add the same popup to show image, qrcode and barcode on the detail page. It should open, when one of the elements is clicked.

* Add change log/history:
    Write Ahead Log: We create an entry in the database, what kind of data is about to be saved. When that is written, we really write the data. After that, we mark the write ahead entry as written. There might be a delta, if the log entry was not successfully updated for any reason, but we accept that - since no data will ever be lost - it might just not be always in state.
    We could use some hash over the data, to later see, if an entry was saved successfully the last time it was intended to be written. This would make things even cleaner. But I am not willing to implement this yet, since I see no big advantage in this.

    The log will write at least:
    - Entity to be written
    - timestamp
    - modified by (admin user)
    - changed values (only the delta). To see everything, one would have to reconstruct the history of an entry.
    - state [logEntryCreated, entryWritten]

    There are possibilities of asynchron timing issues and concurrent requests, but I am willing to live with them. With this system we have simplicity. And that is the most important factor. It is more than anything before (nothing). So yeah - might it be what it is. I am fine with it. And in the end, someone will find out, who tried to modify stuff. There are easier attack vectors than that, and a really willing attacker will find better ways to create chaos.

    I think sooner or later we will want to have an "archive that" option, to clean out the logs. I am not sure, what that will/should look like. A good way could be to say for example: "Okay, here is a day, where we make "Stocktaking day". We check, what really is still there - and archivate all the logs prior to this day together with the measured stock.
    That way, we have a safe state, after which we can start from "new".
    The archive could be a copy of the original log table extended by a datetime timestamp at the end, for example: log_archive_20260525_083734.
    So if you ever need that data again, it would be possible to build easy loaders for that.
    If you need to reconstruct more complex data, that would also be possible, but for foreign entities you'd have the efford to follow their complete history. Not the nicest way, but possible.

* Go through the code and check all TODO's.

* ✅ Start a devlog instead of twitch streams - because it might be more of an interest. For now I choose bluesky and short messages. Bsky: https://bsky.app/profile/eska1000.bsky.social

* ✅ Create website for the project (OishiiAssets.com)

* Create developer documentation sites for the project: OishiiAssets.com/docs.

* Cleanup Readme.md
    - Add "introduction" and "first steps" section, link for further usage info to project website.
    - Add videos that show, how the plugin should be used.
    - Bring roadmap to project website.
    - Add information on how to contribute and how to make feature requests. (Github issues please).
    - Bring information about setting up dev environment to developer documentation.
    - Bring information about alle the custom components to developer documentation /oishii-desu.de/itam/docs/vue-components
    - Bring description of data-structure to github.

* Release in Nextcloud Appstore.

* Add install documentation to Readme.md, when plugin is released in the App-Store.

* Add video for installation instructions.

* Add videos for developer and contributor instructions and link them in readme.md and website.

* Build tests:
    - Unit tests
    - Integration tests
    - E2E Tests

* Add video (or videos) to explain, how the entity layers work: How are entities created, how are there definitions passed to the vuejs layer, how are dynamic dialogs are built upon this architecture? (Modals in the editor view).

* Add batch processing to list views:
    - batch delete

* Add batch editing for entities
    - change common values (same field), like shopware allows this.

* Batch printing labels

* Batch printing qrcodes.


## Aktuelle Funktionen

Keine

## Kommende Funktionen

1. Hardware Inventory
2. History
3. License Management
4. Reports + Stats
5. Exports
6. Imports


### Kommende Funktionen: 1. Hardware Inventar

Inventarisierung und Verwaltung von Hardware, bspw. Computer, Monitore, Notebooks, Laptops, Telefone, Headsets, Tastaturen, Mäuse, ...

Ein Datensatz im Inventar besteht unter anderem aus diesen Feldern:

- Geräte-Name
- Standort (bspw. "Filiale Allgäu" oder "Campus 1, Block A")
- Position (Arbeitsplatz 217)
- Kauf-Datum
- Verkäufer
- Inventarnummer (kaufmännisches Inventar)

und weitere. Die Felder sind neben Standard-Feldern flexibel erweiterbar.


### Kommende Funktionen: 2. Lizenz Management

Manage deine Software-Lizenzen.


### Kommende Funktionen: 3. Reporte und Exporte

ITAM unterstützt bei der Erstellung von Berichten und Exporten.
Jeder Report umfasst eine flexible Auswahl an Datensätzen und Feldern in auswählbarer Reihenfolge.
Es werden 2 Export-Formate unterstützt: druckbare HTML-Seiten und CSV-Dateien.


## Feature Requests

* ✅ QR-Codes als URLs (Chlorophylllius - Twitch)<br/>QR-Codes als URLs, welche direkt ins Asset-Maanagement verlinken.

* ✅ Bilder der Assets hinterlegen (Chlorophylllius - Twitch)

* ✅ Mengen-Angaben (bspw. bei Kabeln und Displays) (Chlorophylllius - Twitch)

* Add device category.
    - We got deviceType, which is meant as a concrete implementation of a kind of device and combined with a manufacturer.
    - DeviceCategory should be a more general information.
    - Example: DeviceCategory: Laptop; DeviceType: Think Pad X11; Manufacturer: Lenovo
    - For clarity: Keep in mind that merchant is a seller, which is completely separated and attached to a purchase and independent from this.
    - The deviceCategory should be attached to the deviceType. One can then filter for the category laptops and will see laptops from different manufacturers and of different types. Alternatively he can filter for devices from a certain manufacturer, laptops from a certain manufacturer, or a specialised version of a laptop.
    - Category should be optional too. I would advice, that if one wants to keep it simple, he could mis-use this a little bit on this level, and just use "type" and ignore merchant and or category.

* When opening an entry in a list, while being for example on page 2, after going back from the entry, you land on page 1.
  A user asks if it is possible, to come back to the original page one where on before, to not having to go to page 2 again.
  (Middle mouse button, or maybe some other improvement?)

* Wizards
    Wizards could be used, to add complexer functionality, that saves time for users.
    Example: Wizard for creating 20 devices: User selects the fields he want to set with specific values, presses go and the system creates the entries and presents the created entries in a list.

* Ausgeliehen an (Chlorophylllius - Twitch)
    - E-Mail Bestätigung / Ausgeliehen, zurückgegeben.

* Bearbeitungs-Historie (Chlorophylllius - Twitch)

* Vor-Ort-Protokolle für Standorte:
    - Es kommt wohl häufiger vor, dass Administratoren Standorte direkt betreuen.
    - Dabei kommt es zu dem Bedarf, dass diese regelmäßig besucht werden  müssen.
    - Es wäre super, wenn man dazu Protokolle führen könnte.
      Einzelne erledigte Wartungsaufgaben sollten in diesen Protokollen festgehalten werden können.
      Hier ist allerdings eine Überschneidung zwischen Aufgaben/Tickets und ITAM bemerkbar.
      Es wäre also interessant, hier Community-Feedback zu haben:
          - Wo wäre das wirklich gut aufgehoben?
          - Wäre es sinnvoll, Ticket-System und ITAM zu verknüpfen?
          - Alternativ kann man ja erstmal einfach nir mit Text-Protokollen oder Protokoll-Listen arbeiten,
            und an diese Links oder Ticket-Nummern mit anheften. Wenn das Zielsystem URLs auflösen kann über Ticket-Nummern,
            könnte man auch so eine Funktion nutzen.
          - Ein Ticket System für Nextcloud kommt ja geplant später auch noch,
            aber ich hätte die Dinge gern flexibel und nicht zwingend gebunden,
            auf der anderen Seite hätte ich sie auch gern so komfortabel wie irgendwie möglich.

* Filter-Presets
    When I think of filter presets, I think of DATEV. They have that nice filter setup in the top left of all their list views in the "DATEV Arbeitsplatz" (DATEV workstation).
    For example, you could then build a filter: "loaned out" or "loan device", so that a list only shows loan devices.


## Systemvoraussetzungen

1. Nextcloud Version 33.x

## Installation

1. Projektordner in custom_apps oder apps verschieben.

2. Nextcloud Admin > Benutzer Icon (oben rechts) > Apps > Links im Menü "Deine Apps" > IT Asset Management<br>a) Custom App installieren<br>Aktivieren

<br><br>
---

# Entwickler Dokumentation


## Verwendete Technologien während der Entwicklung und eingebundene Bibliotheken.cla

* Docker Container (Beispiel docker-compose.yml siehe unten)

* Nextcloud

* Vue.js

* PHP

* QR-Code Generator (Kazuhiko Arase, https://github.com/kazuhikoarase/qrcode-generator)

* Barcode Generator (Johan Lindell, https://github.com/lindell/JsBarcode)


## Beispiel der Installation der Entwicklungsumgebung

### 1. Docker installieren

### 2. Ordner für das Projekt erstellen.
```
mkdir sfxonitam
chdir sfxonitam
```

### 3. docker-compose.yml in neuen Ordner kopieren oder erstellen:

```
nano docker-compose.yml
```

Datei-Inhalt:

```yml
version: "3"

services:
  itam:
    image: nextcloud:latest
    container_name: itam
    restart: always
    ports:
      - "88:80"
      - "22:22"
    networks:
      - web
    environment:
      - XDEBUG_ENABLED=1
      - XDEBUG_REMOTE_HOST=172.17.0.1
      - VIRTUAL_HOST="itam.local"
      - VIRTUAL_PORT=88
    volumes:
      - "./:/var/www/html"
      - "itam_db:/var/lib/mysql"
  itam_db:
    image: mariadb:latest
    container_name: mysql_itam
    networks:
      - web
    environment:
      - MYSQL_ROOT_PASSWORD=root
      - MYSQL_USER=nextcloud
      - MYSQL_PASSWORD=nextcloud
      - MYSQL_DATABASE=nextcloud
networks:
  web:
    external: false
volumes:
  itam_backend_cache:
    driver: local
  itam_db:
    driver: local
```

### 4. Docker Container starten

```bash
docker compose up -d
```

### 5. NVM und NPM installieren

```bash
# In den Container wechseln
docker exec -it itam bash

curl -o- https://raw.githubusercontent.com/nvm-sh/nvm/v0.39.7/install.sh | bash

export NVM_DIR="$HOME/.nvm"
[ -s "$NVM_DIR/nvm.sh" ] && \. "$NVM_DIR/nvm.sh"

nvm install --lts
nvm use --lts

node --version
```

Die Versionsnummer sollte ausgegeben werden. Es ist in der Regel nur notwendig, dass man über der benötigten Version liegt.
Nur in Ausnahmefällen sollte man exakt die in der beim kompilieren angegebene avisierte nmp Version verwenden.
Da hier nvm eingesetzt wird, sollte ein Wechsel dorthin kein Problem darstellen.

```bash
npm install
npm i --save @nextcloud/axios @nextcloud/dialogs @nextcloud/initial-state @nextcloud/l10n @nextcloud/router @nextcloud/vue-richtext vue-material-design-icons vue-click-outside
npm i --save-dev vite-plugin-eslint vite-plugin-stylelint


```

### 7. Einige ESLint Regeln deaktivieren (Optional)

Das reduziert die Anzahl an Warnungen, die beim Kompilieren ausgegeben werden, was die Ausgabe beim Kompilieren leichter lesbar macht.

```
nano eslintrc.cjs
```

Neuer Datei-Inhalt:

```cjs
module.exports = {
    globals: {
        appVersion: true
    },
    parserOptions: {
        requireConfigFile: false
    },
    extends: [
        '@nextcloud',
    ],
    rules: {
        'import/extensions': 'off'
        'jsdoc/require-jsdoc': 'off',
        'jsdoc/tag-lines': 'off',
        'vue/first-attribute-linebreak': 'off',
        'vue/html-indent': ['error', 4],
        'indent': ['error', 4],
    },
}

```

## Kompilieren von Vue.js

```bash
# 1. ssh into container or docker exec in container:
docker exec -it itam bash

# 2. Go to app directory.
cd /var/www/html/custom_apps/sfxonitam

# 3. Compile
npm run dev

# 4. Alternatively compile prod environment: npm run prod
```

## Datenbank Migration ausführen

# 2. Go to root directory.

```shell
# Go to nextcloud root directory.
cd /var/www/html

# Run upgrade.
php -d memory_limit=512M occ upgrade

# Disable Maintenance Mode.
php -d memory_limit=512M occ maintenance:mode --off
```

## Datenmodell

```mermaid
erDiagram
    Device }o--o| Position : has
    Device }o--o| DeviceType : has
    Device }o--o| ItamUser : has
    Device }o--o| Merchant : has
    Device }o--o| DeviceStatus : has
    Position }o--o| Location : has
    DeviceType }o--o| Manufacturer : has

    Device {
        BIGINT id PK
        string name UK
        BIGINT deviceStatusId FK "DEFAULT NULL"
        BIGINT positionId FK "DEFAULT NULL;<br>Im Sinn von Position"
        BIGINT deviceTypeId FK "DEFAULT NULL;"
        BIGINT itemUserId FK
        string serialNumber
        string serialNumber2
        string assetNumber "Anlagennummer"
        BIGINT merchantId FK "DEFAULT NULL"
        string invoiceNumber
        DATETIME purchaseDate "DEFAULT NULL"
        string customFields "LONGTEXT; Contains a JSON string"
        string comment
    }

    DeviceStatus {
        BIGINT id PK
        string name
        string comment
    }

    Location {
        BIGINT id PK
        string name
        string comment
    }

    Position {
        BIGINT id PK
        BIGINT locationId FK "DEFAULT NULL<br>Im Sinn von Standort"
        string name
        string comment
    }

    DeviceType {
        BIGINT id PK
        string name UK
        BIGINT manufacturerId FK "DEFAULT NULL"
        string comment
    }

    ItamUser {
        BIGINT id PK
        string firstname
        string lastname
        string email
        string comment
    }

    Manufacturer {
        BIGINT id PK
        string name UK
        string comment
    }

    Merchant {
        BIGINT id PK
        string name
        string comment
    }
```

## Fragen während der Entwicklung

Nachfolgend habe ich Fragen zusammengestellt, die ich mir während der Entwicklung gestellt habe.

1. Was ist OCA für ein Namespace?

* OCA steht für „Owncloud Apps" – ein historisch gewachsener Name aus der Zeit, bevor Nextcloud aus ownCloud hervorgegangen ist. In Nextcloud hat er sich als Konvention erhalten. OCA taucht in zwei Kontexten auf:

a) PHP-Namespace (serverseitig)
\OCA\ ist der Top-Level-PHP-Namespace für alle Nextcloud-Apps. Nextcloud verwendet einen PSR-4-Autoloader, bei dem \OCA\MyApp auf das Verzeichnis /apps/myapp/lib/ gemappt wird. Nextcloud
Jede App bekommt also ihren eigenen Unter-Namespace darunter, z. B.:

\OCA\Files\Controller\...
\OCA\MyApp\Service\...

Dabei gilt: OCA ist für Apps reserviert, während der Kern von Nextcloud unter OC\Core liegt.


b) 2. JavaScript-Namespace (clientseitig)
Das globale window.OCA-Objekt stellt Namespaces für app-spezifisches JavaScript bereit. Apps registrieren sich unter diesem Objekt, um ihre APIs und ihren Zustand zugänglich zu machen.
Klassisches Beispiel wäre OCA.Files.fileActions. Dieser Ansatz gilt mittlerweile als weitgehend veraltet – moderne Apps sollen stattdessen das separate NPM-Paket @nextcloud/files verwenden.


2. Welche Datenbank-Wrapper werden verwendet?<br>
Offenbar läuft im Hintergrund DOCTRINE.


3. Kann ich im Ordner Controller einfach neue Controller hinzufügen,
oder läuft alles über ApiController und PageController?
  * Ich konnte es nur mit einem einmaligen CamelCase Dateinamen zum Laufen bekommen.
  * Ansonsten funktioniert es zuverlässig. Das Caching macht ggf. Probleme aktivieren und deaktivieren der App soll helfen -> das habe ich noch nicht gestetet. Ansonsten hilft das Anheben der Version und das Ausführen des App Update Mechanismus.


4. Wie funktioniert das Senden von Formularen inkl. CSRF Token?

Eine von Nextcloud bereitgestellte Version von axios fügt automatisch den benötigten CSRF-Token hinzu:

```js
// Axios importieren.
import axios from '@nextcloud/axios'

// Beispiel-Methode, welche Formulardaten sendet. name, invoiceDate und selectedUser sind jeweils Variablen im vue script -
// hier nicht definiert - sie würden weiter oben - also globaler definiert werden und an Eingabeelemente gebunden werden (v-model="name").
async function submitForm() {
    console.log('submitForm');

    if (!name.value) {
        // Fehlerbehandlung
        return
    }

    try {
        const response = await axios.post(
            generateUrl('/apps/sfxonitam/device/save'),
            {
                name:        name.value,
                invoiceDate: invoiceDate.value?.toISOString().split('T')[0] ?? null,
                userId:      selectedUser.value?.id ?? null,
            }
            // Kein manueller CSRF-Header nötig –
            // @nextcloud/axios ergänzt ihn automatisch!
        )
        console.log('Gespeichert:', response.data)
    } catch (error) {
        console.error('Fehler beim Speichern:', error)
    }
}
```

5. Woher kommt NcListItem, dass im VueJs Code von Nextcloud immer wieder verwendet wird?

NcListItem kommt aus dem offiziellen @nextcloud/vue-Paket – der zentralen Vue-Komponentenbibliothek von Nextcloud.

https://github.com/nextcloud-libraries/nextcloud-vue/blob/e5d5bd6e8abed8ef4670be69cd69beae237013c5/src/components/NcListItem/NcListItem.vue#L41


6. Wie kann man die Actions verwenden, wie es NcListItem macht?

NcListItem verwendet hierzu NcActions.
Da es sich hierbei ebenfalls um eine Component aus nextcloud-vue handelt, kann diese weiterverwendet werden.

NcActions und NcAction Button einbinden:
```
import NcActions from '@nextcloud/vue/components/NcActions'
import NcActionButton from '@nextcloud/vue/components/NcActionButton'
```


Im HTML-Teil definieren:
```
<NcActions>
    <NcActionButton @click="onEditDevice(device)">
        <template #icon>
            <NcIconSvgWrapper :path="mdiPencil" :size="20" />
        </template>
        Bearbeiten
    </NcActionButton>
    <NcActionButton @click="onDeleteDevice(device)">
        <template #icon>
            <NcIconSvgWrapper :path="mdiDelete" :size="20" />
        </template>
        Löschen
    </NcActionButton>
</NcActions>
```

Die Methoden müssen noch ausdefiniert werden, also hier bspw. onEdit und onDelete. Die übergebenen Parameter sind ein Daten-Objekt aus unserem Projekt.


7. Caching

Änderungen an Controllern werden nicht immer sofort übernommen.
Das Problem ist vermutlich der aktivierte opcache im Nextcloud Image.
Ich habe ihn folgendermaßen deaktiviert:

```cli
# Ordner angelegt:
[nextcloud-ordner]/php/

# Datei angelegt
nano ./php/zzz-opcache.ini

# Inhalt der Datei gespeichert:
opcache.enable=0
opcache.enable_cli=0
```

Anschließend in Docker-Compose unter Volumes folgendes eintragen:

```yml
- "./php/zzz-opcache.ini:/usr/local/etc/php/conf.d/zzz-opcache.ini"
```

Das sieht dann darin also in etwa so aus:
```
services:
  [...]
  itam:
    [...]
    volumes:
      - "./:/var/www/html"
      - "itam_db:/var/lib/mysql"
      - "./php/zzz-opcache.ini:/usr/local/etc/php/conf.d/zzz-opcache.ini"
```

Eine Anzeige der PHP-Ini sollte danach für den Wert ```opcache.enable``` den Wert ```Off``` ergeben.


8. Adminer

Wenn ich eine adminer.php in das Root-Verzeichnis lege, wird diese nicht angezeigt.

-> Grund: htaccess-Datei verhindert dies.

Einfach diese Zeile hinzufügen:

```
RewriteCond %{REQUEST_FILENAME} !/adminer\.php$
```

Sie muss kurz vor das Ende der Datei hier:

```
  RewriteCond %{REQUEST_FILENAME} !/richdocumentscode(_arm64)?/proxy.php$
  RewriteCond %{REQUEST_FILENAME} !/adminer\.php$
  RewriteRule . index.php [PT,E=PATH_INFO:$1]
  RewriteBase /
  <IfModule mod_env.c>
    SetEnv front_controller_active true
    <IfModule mod_dir.c>
      DirectorySlash off
    </IfModule>
  </IfModule>
</IfModule>
```

9. Statische Javascript-Dateien und andere Assets einbinden.

I did it like this before,
but now I altered the file a bit,
and added it as a static file with an import.

I had to change the bottom part of the original library:

```export default qrcode;```


Die Datei vite.config.js anpassen. Ich habe alle relevanten Stellen mit <-- Neu markiert.

```js
import { createAppConfig } from '@nextcloud/vite-config'
import { join, resolve } from 'path'
import { copyFileSync, mkdirSync } from 'fs'    <-- Neu

// Neu
const copyStaticAssets = () => ({
    name: 'copy-static-assets',
    closeBundle() {
        mkdirSync('js/vendor/qrcode-generator-kazuhiko-arase', { recursive: true })
        copyFileSync(
            'static/qrcode-generator-kazuhiko-arase/qrcode.js',
            'js/vendor/qrcode-generator-kazuhiko-arase/qrcode.js'
        )
    }
})
// Ende Neu

export default createAppConfig(
    {
        // deine Entries...
    },
    {
        createEmptyCSSEntryPoints: true,
        extractLicenseInformation: true,
        thirdPartyLicense: false,
        config: {
            plugins: [copyStaticAssets()],    <-- Neu
            resolve: {
                alias: {
                    '@': resolve('src'),
                },
            },
        },
    },
)
```

Dadurch sollte die Datei dann in den Ordner ./js/vendor/qrcode-generator-kazuhiko-arase/qrcode kopiert werden.

Dann kann man sie in allen benötigten Templates einbinden,
also bspw. in ```./templates/device/editor.php``` so hinzufügen:

```php
Util::addScript(Application::APP_ID, 'vendor/qrcode-generator-kazuhiko-arase/qrcode');
```

In vue ist sie dann automatisch als globales Script geladen.
Es kann dann auf diese Art verwendet werden:

```js
// Ganz oben das hier einbinden:
declare function qrcode(typeNumber: number, errorCorrectionLevel: string): any

// Die Komponente definieren:
const qrCodeSvg = ref<string | null>(null)

// Funktion zum Generieren der QR-Codes schreiben
function generateQrCode(id: number) {
    const qr = qrcode(0, 'M')
    qr.addData(generateUrl(`/apps/sfxonitam/device/detail?deviceId=${id}`))
    qr.make()
    qrCodeSvg.value = qr.createSvgTag(4, 0)
}

// Zum Ausführen bspw. nach dem Laden der Geräte-Daten das hier hinzufügen:
generateQrCode(id)

// also so hier bspw.:
onMounted(async () => {
    await loadDeviceStatis()
    await loadDeviceTypes()
    await loadItamUsers()
    await loadMerchants()
    await loadPositions()
    await loadQuantityUnits()

    if (deviceId.value) {
        await loadDevice(deviceId.value)
        generateQrCode(deviceId.value)
    }
})

// An der richtigen Stelle ausgeben lassen:
<div v-if="isEditMode && qrCodeSvg" v-html="qrCodeSvg" :class="$style.qrCode" />

// Ggf. noch mit Style/CSS gestalten:
.qrCode {
    margin-top: 8px;
    width: 120px;
    height: 120px;
}

.qrCode :global(svg) {
    width: 100%;
    height: 100%;
}
```

## Komponenten

### SfxonTable

* Mit dieser Komponente können Tabellen erstellt werden.

* SfxonTable wurde so konzipiert, dass sie unabhängig vom Datentypen funktioniert, und über Definitionen ganze Listen von Datensätzen darstellen kann.

* Die Komponente besteht aus diesen Unter-Komponenten:
    - SfxonTableHeader
    - SfxonTableBody
    - SfxonTableRow

#### Event Handler

Es gibt drei Event-Handler, die verwendet werden können, um auf den Hover-Status von Zeilen und Spalten zu reagieren:

Callback-Name | Signatur                              | Priorität
--------------|---------------------------------------|-----------
onColHover    | (dataRow, col) => boolean | void      | Hoch - wenn sie true zurück gibt, wird onRowHandler unterdrückt.
onRowHover    | (dataRow) => void                     | Niedrig - feuert nur, wenn kein onColHover definiert oder dieser false/void zurückgibt
onRowLeave    | (dataRow) => void                     | Immer beim Verlassen der Zeile

**Einsatz der Event Handler:**

```js
// Define Event Handlers in calling vue Element, Component or View:
function onColHover(dataRow: any, col: any): boolean | void {
    // do something, return true to suppress on RowHover
}

function onRowHover(dataRow: any) {
    // do something
}

function onRowLeave(_dataRow: any) {
    // do something
}

// Assign the Event Handlers in the col definition:
const columns = [
    {
        type: 'image',
        label: t('sfxonitam', 'Image'),
        key: 'imageFileId', 
        colHandler: onColHover,
        rowHandler: previewImage,
        rowLeaveHandler: previewClear
    },
]
```

Eingesetzt wird das bspw. im View *DeviceList.vue*. Dort werden die Events verwendet, um:

* in der Seitenleiste eine Bild-Vorschau darzustellen wenn man über die Zeile hovert
* falls man aber über der Spalte QR-Code hovert, wird der QR-Code statt des Bildes an dieser Stelle angezeigt.
* eine Besonderheit ist, dass der colHandler aktuell nur beim QR-Code Einsatz findet. Dieser wird also nur ausgelöst, wenn man über der QR-Code Spalte hovert - ansonsten wird dort immer der Row-Handler bei jeder Zeile ausgelöst. Dadurch ist in der Regel das Bild des Eintrages zu sehen, und nur der QR-Code, wenn man auch wirklich über der QR-Code Zeile hovert.


## Custom Fields

* **Morphing table topology.**

* Use a naming schema. Every column should be **prefixed** with ```c_```, e.g. ```c_mac_address```.

* Since we are working in the **context of the app,** the **prefix for columns is enough efford**,
    to differenciate custom fields from default fields. No other parts of Nextcloud will use our tables,
    and if any plugin developer ever will, he should follow this standard.

* **Supported datatypes** in the beginning:
    - **VARCHAR** with LENGTH definition (with optional index, not searchable/filterable/sortable without index).
    - **DECIMAL** with LENGTH definition (needs to length fields, e.g. 10,4, with optional index, not searchable/filterable/sortable without index).
    - **INTEGER** with LENGTH definition.
    - **BOOL** (on/off), with a switch display. Integrated in the database as INT(1).
    - **FILE** - often required, for example to upload invoices. In the end, this is a foreign key on media, but with a different user interface.
    - **LONGTEXT** (not searchable for now)
    - **DATE** (optional index, not searchable/filterable/sortable without index).
    - **DATETIME** (optional index, not searchable/filterable/sortable without index).
    - **FOREGIN_KEY** BIGINT (20), here the user also has to select the related entity (always indexed?, index needed?).

* For **Sqlite Support** we need at least **SQLite Version 3.35.0**, because **SQLite before didn't support DROP COLUMN**.

* Only support **CREATE COLUMN** and **DROP COLUMN**, but **not ALTER COLUMN,** sinde SQLite does not support this feature.

* Since SQLite does not support altering table columns, and modifying database schemas later would have to be done carefully,
the decision is to **not let someone alter custom fields**. If one really needs to alter the technical name of a custom field,
instead it should be done by **creating a new column**, **moving the data** of the old column there, and then **removing the old column**.
This will **not** be done **automatically**. Either it is done in the database directly. Maybe later a *migrate column to different colum* is added. But lets keep it simple for now.


### Morphing tables vs. JSON Fields vs. Multiple columns.

There are a couple of design concepts, one could implement custom fields with. Each of it comes with it's own **tradeoffs**. The **decision** for MORPHING TABLES in this project came from the following reasons:

Morphing TABLES means, the database schema is altered, whenever a custom field is added or removed. It does really affect the design of the database, albeit to a limited extend.

Different approaches are JSON FIELDS or JOINED TABLE.

The reasons for a decision against JSON FIELDS are:
    - JSON Field means, one column of type JSON (or LONGTEXT) is used, to save all data of custom fields for one row in it.
    - They are not too nice to handle/inspect/alter with tools like adminer.
    - They can be used for more complex datatypes, but they are likely used in a way that breaks normalization.
    - They are differently implemented in different database systems (dbms) - there is no general solution.
    - The ability to search and filter them is not consistently given above different dbms.

The reasons for a decision against JOINED TABLE are:

- JOINED TABLE describes a concept, where there is one table, that holds a row for each custom field for a certain entity. If you have 20 different custom fields filled for one main entity, it means this separate table contains 20 rows for this. To fetch them all, one had to query against the foreign key of the main entity.

- Overhead in developement: it really takes much more efford, to implement something like that.

- Datatype support: Usually systems with joined tables are built either with one column type (String, VARCHAR), which comes with a couple of tradeoffs, like limited length, parsing before and after adding data on the executional layer, large indexes.

- The datatype support could be approached, by building a table that uses multiple columns - one for each supported datatype. For example this could be: data_string (VARCHAR(4096)), data_int (11), data_decimal(10,4), data_date, data_datetime, data_bigint (20), ...
This on the other hand would lead to fast growing tables and mean an overhead in implementing search and other stuff, it can be even worse than having empty columns in morphing tables, since here data would be growing linear proportional for every added row, according to the number of datatypes that are supported.

- Searching something like this needs strong indexing. It's possible, but really disliked by the author of this app.

The *pro* reasons for a decision for MORPHING TABLES:

- Native database schema is used.

- Normalization features can be kept.

- Performance in search, filtering, etc.

The *cons* for the decision for MORPHING TABLES:

- May have to decline a couple of features from auto-loading - e.g. the Nextcloud database layer.

- Unecessary custom fields are added to every row. For example, one day it probably will make it possible, that only specific types of devices can use certain custom fields, the database colums for these custom fields will created for every row in that table, even if they are not used. JSON Fields and JOINED Tables have more flexibility in that. If one would expect more than 50 or 100 custom fields, it might be adviced, to get away from that schema and overthink it. But I'd rather keep it that way, and additionally implement a second probability to use JSON Custom Fields for data that is not likely to be searched and filtered, instead of not doing it with MORPHING TABLES. This could be a good starting point for contributors who want to add JSON Field support in the future.

1. **Performance**

Morphing the schema brings **native columns** to the database. **Default search features** can be used, **indexes** can be used. Search, Filter and Sort will be easy to implement. Empty columns (null-Values) are accepted for now, since they can not be avoided in this solution.

2. **Compatibility**

* Since NextCloud uses **doctrine** and supports to choose from **different database systems** for the backend, one has to look at the possible features. The database that is used for **default installations** is **SQLite**. SQLite is a small database with a **limited feature set**.

* All three major supported dbms (**SQLite, MySQL/MariaDB, PostgresSQL**) handle **JSON fields** a little bit **different**. There are also differences in the syntax for MySQL/MariaDB - meaning for those databases, that should be the most compatible.

* SQLite only supports **DROP COLUMN** for tables **from version 3.35** (2021). I consider to **just show a warning** in the **custom field edit screens**. I hope to be able to **detect the database version**, and only show the warning, when this kind of database is used. I'll also **disable the "Remove Custom Field" option** for older or incompatible dbms.

#### Important implementation conciderations

`ALTER TABLE` can take long time on large databases in some dbms.
Show a warning, that this could happen, and should be used cautios.

Strict validation: Check Field name, type, length and more features where needed, check if field name already is taken.

Secure `DROP COLUMN` with a forced input "i accept", to make sure, that the user is sure,
that this will delete the data in this columns forever.


## Performance Optimization

1.  **Loading data in list views**

- Joins, intead of entity loading.
    
    * Loading related entities directly with joins, instead of loading one after the other.

    * Only loading that data, that is really needed.
    
    * Do not load fulltext fields for tables. Better load only a short portion of them for table views.

- Paged and lazy loading
    
    * Convert everything to paged and lazy loading. Remove all full search functionality from entity mappers.

2. **Loading data for entity select fields**

* We have to see, if NextClouds select boxes support lazy loading natively. If not: implement it.

## Barcodes

Barcodes können verwendet werden, um leicht nach Assets zu suchen, bspw. mit einem Barcode Scanner.
Das zentrale Suchfeld unterstützt die Suche danach.

Barcodes sind gepräfixt:

DEV = Device = Ein Barcode für ein Gerät.
LIC = License = Ein Eintrag im Lizenz-Management.

Als Trennzeichen wird ein Bindestrich verwendet. Das sorgt auch für Kompatibilität mit ggf. anderen Barcode-Typen.

Das Gerät JP001 erhält also bspw. als Barcode Wert:

DEV-JP001

Dadurch ist es für eine Suchfunktion leichter, direkt zum Gerät oder der Lizenz zu springen.

## Handling Translations

## Step 1: Convert texts in the code
 
Every text visible to the user is a **fixed English string literal** inside `t('sfxonitam', '…')`. This applies to template text, `:label`, `:placeholder`, `:title`, `:aria-label`, and texts in the script (error messages, type labels).
 
```vue
{{ t('sfxonitam', 'Save') }}
:label="t('sfxonitam', 'Name')"
t('sfxonitam', 'Custom Fields for {name}', { name: props.customFieldGroup.name })
```

## Step 2: Generate the template and merge into the `.po` file
 
In the app folder (`custom_apps/sfxonitam`):
 
```bash
php translationtool.phar create-pot-files
msgmerge --update --backup=none --no-fuzzy-matching \
  translationfiles/de/sfxonitam.po translationfiles/templates/sfxonitam.pot
```
 
`msgmerge` adds new texts to the `.po` file with an empty `msgstr` and leaves existing translations unchanged. The warning about `js/…chunk.mjs` can still be ignored.

```bash
# The translation tool is an external tool that has about 400kb.
# Because of that, we did not commit it into the project.
# It can be downloaded in fresh installations:
curl -L -o /usr/local/bin/translationtool.phar https://github.com/nextcloud/docker-ci/raw/master/translations/translationtool/translationtool.phar
chmod +x /usr/local/bin/translationtool.phar
ls -la /usr/local/bin/translationtool.phar

# The file should be a couple of hundret megabyts size. If it is not smaller, curl possibly only loaded an error message.
# Then it is adviced to look into the file, to check if it is valid: /usr/local/bin/translationtool.phar.
```

## Step 3: Find and enter missing translations
 
Show all entries that are still untranslated:
 
```bash
msgattrib --untranslated translationfiles/de/sfxonitam.po
```
 
Enter the translations in `translationfiles/de/sfxonitam.po` in the `msgstr` field:
 
```
msgid "Edit purchase"
msgstr "Kauf bearbeiten"
```
 
Placeholders such as `{name}`, `%s`, or `%1$s` are kept unchanged.


## Step 4: Generate `l10n/` and test
 
```bash
php translationtool.phar convert-po-files
```


## Finally Step 5: Texts that have been deleted in the source code
 
After the first `msgmerge`, translations that no longer occur in the code end up as `#~` entries at the end of the file.
These entries should be reviewed before they are deleted:
 
```bash
msgattrib --only-obsolete translationfiles/de/sfxonitam.po
```
 
If a text appears there that is still needed, it is probably written as a variable or assembled from parts in the code.
In that case, it should be converted according to the rules above.
