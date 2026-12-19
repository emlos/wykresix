# Wykresix

## Pierwsze uruchomienie

Na Windowsie i macOS uruchom [Docker Desktop](https://docs.docker.com/compose/install/). Na Linuxie może być też Docker Engine z Compose. Komendy działają w PowerShellu i w terminalu na Linuxie i macOS.

```sh
git clone https://github.com/emlos/wykresix.git
cd wykresix
docker compose up --build
```

Docker sam zainstaluje zależności, ustawi lokalny klucz i wykona migracje SQLite, także dla serii.
Jak w logu będzie `Development Server ... started`, otwórz [localhost:8000](http://localhost:8000).
Następnym razem wystarczy `docker compose up`.

Jeśli Docker już działał przed pobraniem zmian, wykonaj `docker compose up -d`.

## Reset hasła

Lokalnie wejdź na [localhost:8000](http://localhost:8000) i wybierz „Nie pamiętasz hasła?”.
Link pojawi się w `/poczta`. To skrzynka demo, nie wysyła prawdziwych maili.
Nie wystawiaj portu Dockera poza localhost.
