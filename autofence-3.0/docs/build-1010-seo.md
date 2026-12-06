# Audyt SEO AutoFence Build 1010

Próba produkcyjnego trybu indeksowania odbyła się na odizolowanym Apache 2.4 i PHP 8.4 z TLS oraz czystą bazą testową. Żądania do hosta `autofence.pl` skierowano lokalnie. Odczyt działającej domeny obejmował kluczowe strony, robots.txt, wcześniejsze mapy i sześć starszych adresów. Dane Google Search Console, indeks Google oraz rzeczywisty ruch wymagają danych właściciela.

| Metryka | Wynik |
| --- | ---: |
| Publiczne adresy HTTP 200 w kopii produkcyjnej, w tym funkcje pomocnicze | 176 |
| Dodatkowe adresy HTTP 200 dostępne w Cloud | 96 |
| Wszystkie wiersze audytu adresów | 272 |
| Szkice redakcyjne bez publicznego URL | 177 |
| Adresy w sitemap kopii produkcyjnej | 148 |
| Błędne adresy map i uszkodzone linki wewnętrzne | 0 |
| Powielone title i meta description w sitemap | 0 |
| Wskazania do redakcyjnego lub źródłowego sprawdzenia | 4 |
| Zweryfikowane HTTP 301 w mapie przekierowań | 18 |

| Typ | Kopia produkcyjna QA | Dodatkowe w Cloud |
| --- | ---: | ---: |
| informacyjna | 14 | 0 |
| kalkulator | 7 | 0 |
| kategoria | 23 | 0 |
| konfigurator | 5 | 0 |
| miasto + usługa | 8 | 0 |
| miejscowość | 31 | 0 |
| poradnik | 26 | 0 |
| produkt | 0 | 86 |
| realizacja | 18 | 0 |
| strona główna | 1 | 0 |
| usługa | 43 | 0 |
| wariant katalogu | 0 | 10 |

Próba nie zawiera danych katalogowych właściciela. Osiemdziesiąt sześć demonstracji ma treść i status wyraźnie ograniczony do Cloud. Dwadzieścia trzy kategorie widoczne w kopii pozostają poza mapą do czasu zatwierdzenia odpowiednich produktów. Osobny test sprawdził publikację i wycofanie produktu oraz jego kategorii. Zdjęcia w crawlu mają atrybuty alt i wymiary. Wszystkie adresy sitemap zwróciły HTTP 200 z własnymi canonical oraz po jednym H1. Raport nie odnotował soft 404 w sitemap. Kontrolne ścieżki zwróciły właściwy status, w tym HTTP 404 dla nieistniejącej strony. Dodatkowe wiersze Cloud obejmują demonstracje i paginację.

- `/sitemap-uslugi.xml` · 62
- `/sitemap-poradniki.xml` · 27
- `/sitemap-realizacje.xml` · 19
- `/sitemap-miejscowosci.xml` · 32
- `/sitemap-uslugi-lokalne.xml` · 8

Mapy pomijają puste grupy. Data lastmod pochodzi z zapisanej daty aktualizacji treści, gdy aplikacja posiada ją w danych. Pola bez wiarygodnej daty pozostają puste. Istniejące URL-e w działającej mapie i `docs/build-1008-przekierowania.csv` porównano z trasami Build 1010. Sześć adresów przekazanych do weryfikacji zwracało HTTP 404 na działającej domenie. Ich cele zostały dobrane na podstawie treści i zweryfikowane na kopii. Pełny obraz starszych adresów zależy od danych właściciela. [Lista publikacji](build-1010-opublikowane.txt) · [Adresy sitemap](build-1010-sitemap.txt) · [Szkice](build-1010-szkice.csv) · [Pełny CSV](build-1010-seo.csv) · [Przekierowania](build-1010-przekierowania.csv)

Sprawdzono wytyczne dotyczące treści tworzonych masowo, stron przejściowych, nienaturalnego powtarzania fraz oraz wartości dla odbiorcy. Mapy dynamiczne obejmują jedynie trasy zatwierdzone i dopuszczone na poziomie aplikacji. Tematy bez wystarczających danych pozostały w planie redakcyjnym. Strony z jednym celem grupują powiązane usługi, narzędzia i zapytania. [Polityka spamowa Google](https://developers.google.com/search/docs/essentials/spam-policies) · [Pomocna treść](https://developers.google.com/search/docs/fundamentals/creating-helpful-content) · [Przewodnik SEO](https://developers.google.com/search/docs/fundamentals/seo-starter-guide) · [Sitemapy](https://developers.google.com/search/docs/crawling-indexing/sitemaps/overview)
