## 4. Manual de configuración, despliegue e instalación

---

### 4.1. Parte Docker Compose 


1.  **Instalar Docker y Docker Compose.**

2.  **Clonar el repositorio:**

    ```bash
    git clone https://github.com/PeioOrbe/AS_Proyecto_Individual
    cd AS_Proyecto_Individual/docker
    ```

3.  **Construir y levantar la aplicación:**

    ```bash
    docker compose up -d --build
    ```
    > Este comando construye la imagen (si es necesario) y levanta todos los contenedores definidos en el archivo `docker-compose.yml`

4.  **Verificar el estado de los contenedores:**

    ```bash
    docker compose ps
    docker ps
    ```
    Para ver los logs en tiempo real:
    ```bash
    docker-compose logs -f
    ```

5.  **Acceder a la aplicación:**

    La aplicación se expone típicamente en **`http://localhost:80`**

6.  **Detener la aplicación:**

    ```bash
    docker compose down
    ```

---

### 4.2. Parte Kubernetes 

Para este despliegue se asume un **clúster activo**. Se ha utilizado **Minikube** con Docker como *driver*.

1.  **Inicio del clúster**

    ```bash
    minikube start --driver=docker
    ```

2.  **Creación de secretos**

    ```bash
    kubectl create secret generic db-secrets \
    --from-file=db_user_pass=./secrets/user_pass.txt \
    --from-file=db_root_pass=./secrets/root_pass.txt
    ```

3.  **Creación de ConfigMap**

    ```bash
    kubectl create configmap db-init-scripts --from-file=./bd
    ```

4.  **Configuración de persistencia**

    * Crear el directorio local para los datos de MySQL:
        ```bash
        sudo mkdir -p /home/cloudpeio/docker/mysql-data
        sudo chown 1000:1000 /home/cloudpeio/docker/mysql-data || true
        ```
    * Aplicar la configuración de **PersistentVolume (PV)** y **PersistentVolumeClaim (PVC)**:
        ```bash
        kubectl apply -f pv-pvc.yaml
        kubectl get pv,pvc
        ```

5.  **Despliegue de la base de datos**

    ```bash
    kubectl apply -f db-deployment.yaml
    kubectl rollout status deployment/bd
    kubectl get pods -l app=bd
    ```

6.  **Despliegue del resto de componentes**

    * **Redis:**
        ```bash
        kubectl apply -f redis-deployment.yaml
        ```
    * **phpMyAdmin:**
        ```bash
        kubectl apply -f phpmyadmin-deployment.yaml
        ```
    * **Aplicación web:**
        ```bash
        kubectl apply -f web-deployment.yaml
        kubectl rollout status deployment/web
        kubectl get pods
        ```

7.  **Creación de servicios**

    ```bash
    kubectl apply -f services.yaml
    kubectl get svc
    ```

8.  **Revisión de logs**

    * **Base de datos:**
        ```bash
        kubectl logs deployment/bd --tail=200
        ```
    * **Aplicación web:**
        ```bash
        kubectl logs deployment/web --tail=100
        ```

9.  **Acceso a la aplicación**

    Utilizando Minikube para exponer el servicio:
    ```bash
    minikube service web
    ```
    
    ```bash
    curl http://192.168.49.2:30080
    ```
