<img src="img/portada.png" alt="¿Quién dijo esta frase?, aplicación web desplegada con Docker Compose y Kubernetes. Al lado, una pregunta del juego con sus tres opciones.">

# ¿Quién dijo esta frase?

![Docker Compose](https://img.shields.io/badge/Docker-Compose-555555?logo=docker&logoColor=white)
![Kubernetes](https://img.shields.io/badge/Kubernetes-Minikube-555555?logo=kubernetes&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.0-555555?logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-SQL-555555?logo=mariadb&logoColor=white)
![Redis](https://img.shields.io/badge/Redis-alpine-555555?logo=redis&logoColor=white)

Este es un proyecto individual de noviembre de 2025. Es un juego web que enseña una frase y pide elegir a su autor entre
tres opciones. El mismo juego se despliega de dos formas: con Docker Compose y con Kubernetes.

<img src="img/juego.png" alt="Dos pantallas del juego: una después de acertar, con el marcador en 7, y otra después de fallar, con el autor correcto">

> This is an individual project from November 2025: a PHP web game that shows a quote and asks who said it. It stores the
> quotes in MariaDB and the score in Redis, and it runs on Docker Compose and on Kubernetes.

## Cómo funciona

La base de datos tiene 725 frases de 39 autores, que se cargan desde [`quotes.csv`](docker/bd/quotes.csv) la primera vez
que arranca. La web elige una frase al azar y la mezcla con otros dos autores. Cada acierto suma un punto en Redis,
asociado a la sesión del navegador, y el marcador se conserva al recargar la página.

```mermaid
flowchart LR
    N[Navegador] --> W["web<br/>Apache y PHP 8.0"]
    W -->|frases| B[("bd<br/>MariaDB")]
    W -->|puntuación| R[("redis")]
    P["phpMyAdmin"] --> B
    D["Netdata<br/>solo en Compose"] -.->|métricas| C["contenedores"]
```

Si Redis no está disponible, el juego sigue funcionando y avisa de que la puntuación está desactivada.

## Servicios

Estas son las direcciones de cada servicio. La base de datos no se publica fuera de la red interna en ninguno de los dos
despliegues.

| Servicio | Docker Compose | Kubernetes |
|---|---|---|
| Juego | `localhost:80` | puerto 30080 del nodo |
| phpMyAdmin | `localhost:8081` | puerto 30081 del nodo |
| Redis | `localhost:6379` | puerto 31679 del nodo |
| Netdata | `localhost:19999` | no se despliega |
| MariaDB | red interna | red interna |

<img src="img/phpmyadmin.png" width="640" alt="phpMyAdmin con la tabla de frases y autores">

En Kubernetes, la web tiene comprobaciones de disponibilidad y de vida sobre la página principal. Los datos de MariaDB
están en un volumen persistente de 5 GiB, las contraseñas en un Secret y los scripts de la base de datos en un ConfigMap.

## Desplegar con Docker Compose

Hace falta Docker con Compose. Los puertos 80, 6379, 8081 y 19999 tienen que estar libres.

```bash
git clone https://github.com/PeioOrbe/AS_Proyecto_Individual.git
cd AS_Proyecto_Individual/docker
docker compose up -d
docker compose ps
```

El juego queda en `http://localhost`. La imagen de la web, `pe10/web:1.0`, se descarga de Docker Hub. Para construirla
en tu equipo a partir del [`Dockerfile`](docker/Dockerfile), ejecuta antes `docker build -t pe10/web:1.0 .`

Para ver los registros y para parar los contenedores:

```bash
docker compose logs -f
docker compose down
```

## Desplegar con Kubernetes

Hacen falta Minikube y `kubectl`. Los comandos se ejecutan desde la carpeta `docker` del repositorio.

```bash
minikube start --driver=docker

kubectl create secret generic db-secrets \
  --from-file=db_user_pass=./secrets/user_pass.txt \
  --from-file=db_root_pass=./secrets/root_pass.txt
kubectl create configmap db-init-scripts --from-file=./bd

kubectl apply -f pv-pvc.yaml
kubectl apply -f db-deployment.yaml
kubectl rollout status deployment/bd

kubectl apply -f redis-deployment.yaml
kubectl apply -f phpmyadmin-deployment.yaml
kubectl apply -f web-deployment.yaml
kubectl apply -f services.yaml
kubectl rollout status deployment/web

minikube service web
```

El último comando abre el juego en el navegador. Si algo falla, los registros se ven con `kubectl logs deployment/web` y
`kubectl logs deployment/bd`.

## Limitaciones

El despliegue está pensado para un equipo local. Las contraseñas de [`docker/secrets`](docker/secrets) son de ejemplo y
están publicadas, así que hay que cambiarlas antes de usarlo en otro sitio. Redis no tiene contraseña, y Netdata tiene
acceso al socket de Docker.

La imagen de Kubernetes, `pe10/quotes-web`, lleva dentro una versión del juego anterior a la de
[`docker/web`](docker/web). En pantalla cambian el mensaje de acierto y el pie de la página.

## Comprobación

El 13 de diciembre de 2026 se ejecutaron los dos despliegues en una máquina de GitHub Actions con Ubuntu. En cada uno se
respondieron 14 frases: 13 aciertos y un fallo a propósito. El marcador terminó en 13 en los dos casos. Las
capturas de esta página salen del despliegue con Docker Compose.

## Autor

El proyecto es de [Peio Orbe Caballero](https://github.com/PeioOrbe). El repositorio no tiene licencia.
