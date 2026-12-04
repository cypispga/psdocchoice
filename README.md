# Paragon / Faktura — psdocchoice 1.1.2

Moduł PrestaShop, który pozwala klientowi wybrać w koszyku rodzaj dokumentu sprzedaży: paragon albo fakturę. Przy wyborze faktury wymaga podania NIP i zapisuje go do adresu fakturowego. Rodzaj dokumentu i NIP widać od razu na liście zamówień i w szczegółach zamówienia w panelu, więc obsługa sklepu wie, jaki dokument wystawić.

Autor: [Cypis — moduły i sklepy PrestaShop na zamówienie](https://cypis.net)

PrestaShop 8.x / 9.x; standardowy checkout Classic / Hummingbird.

Instalacja: Moduły → Menedżer modułów → Załaduj moduł → psdocchoice.zip.
Aktualizacja: wgraj nowsze archiwum w Menedżerze modułów (wykonaj kopię zapasową przed wdrożeniem).

- Konfiguracja modułu: włącz/wyłącz wybór dokumentu w checkout.
- Wybór Paragon / Faktura **wyłącznie w kroku płatności**, domyślnie Paragon.
- Po wybraniu Faktury obowiązkowy NIP, zapisywany do pola `vat_number` osobnego adresu fakturowego (`ps_address`), bez zmiany historycznych adresów.
- Dane wyboru i NIP w `PREFIX_psdocchoice_cart` oraz `PREFIX_psdocchoice` (powiązanej z orders.id_order).
- Kolumna Dokument na liście zamówień; podgląd NIP i zmiana rodzaju dokumentu w edycji zamówienia.
- Wyłączenie nie usuwa historycznych wpisów; nowe zamówienia są zapisywane jako Paragon.
- Wybór Faktura NIE wystawia automatycznie faktury. Wymagalność NIP dotyczy modułu i standardowego checkoutu, nie zmienia globalnej konfiguracji PrestaShop.
- Niestandardowe one-page checkout i zewnętrzne widgety płatności mogą wymagać dodatkowej integracji/testów.

## Poprawka 1.1.2
Usunięto konflikt nazwy metody isEnabled() z metodą statyczną ModuleCore::isEnabled() w PrestaShop.

## Autor i wsparcie

Moduł stworzył **cypis.net**. Projektujemy i wdrażamy sklepy internetowe oraz tworzymy moduły PrestaShop na zamówienie: integracje z programami do fakturowania, automatyzacje i dopasowanie checkoutu do potrzeb sklepu.

Potrzebujesz integracji z niestandardowym checkoutem, automatycznego wystawiania faktur albo pomocy przy wdrożeniu? Napisz: [cypis.net](https://cypis.net)# psdocchoice
