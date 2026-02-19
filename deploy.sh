#!/bin/bash

# Deployment script for News Agency System

set -e

echo "Starting deployment of News Agency System..."

# Create namespace
kubectl create namespace news-agency-system --dry-run=client -o yaml | kubectl apply -f -

# Apply secrets
kubectl apply -f k8s/secrets.yaml

# Apply configmaps
kubectl apply -f k8s/configmap.yaml

# Deploy database
kubectl apply -f k8s/mysql.yaml

# Wait for database to be ready
echo "Waiting for database to be ready..."
kubectl wait --for=condition=ready pod -l app=mysql -n news-agency-system --timeout=120s

# Deploy Redis
kubectl apply -f k8s/redis.yaml

# Wait for Redis to be ready
echo "Waiting for Redis to be ready..."
kubectl wait --for=condition=ready pod -l app=redis -n news-agency-system --timeout=60s

# Deploy MailHog
kubectl apply -f k8s/mailhog.yaml

# Deploy application
kubectl apply -f k8s/application.yaml

# Wait for application to be ready
echo "Waiting for application to be ready..."
kubectl wait --for=condition=ready pod -l app=news-agency-app -n news-agency-system --timeout=120s

# Deploy workers
kubectl apply -f k8s/workers.yaml

echo "Deployment completed successfully!"

echo "Services deployed:"
echo "- Application: news-agency-service (ClusterIP)"
echo "- Database: mysql-service (ClusterIP)"
echo "- Redis: redis-service (ClusterIP)"
echo "- MailHog: mailhog-service (ClusterIP)"

echo "To access the application, set up port forwarding:"
echo "kubectl port-forward svc/news-agency-service 8000:80 -n news-agency-system"
echo "Then visit http://localhost:8000"

echo "To access MailHog for email testing:"
echo "kubectl port-forward svc/mailhog-service 8025:8025 -n news-agency-system"
echo "Then visit http://localhost:8025"