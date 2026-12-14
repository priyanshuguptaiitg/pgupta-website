# BTS API — Spring Boot as a Vercel container service.
# Built and run by Vercel (see vercel.json, service "bts-api"); no proxy
# quirks on the builder network, so plain Maven works here.
FROM maven:3.9-eclipse-temurin-17 AS build
WORKDIR /app

# Resolve dependencies first for Docker layer caching.
COPY pom.xml .
RUN mvn -q -B dependency:go-offline

COPY src ./src
RUN mvn -q -B package -DskipTests

# --- Runtime: slim JRE. Schema + demo data are created automatically on
# startup (Hibernate ddl-auto + data.sql), so the container is stateless.
FROM eclipse-temurin:17-jre-alpine
WORKDIR /app

# Public root bundle for the TiDB TLS connection (the chain is publicly
# rooted, matching how the BitPe PHP app connects).
RUN apk add --no-cache ca-certificates

COPY --from=build /app/target/*.jar app.jar

# Vercel sets $PORT; Spring binds to it. The context path lives in
# application.properties (same prefix locally and in production).
EXPOSE 8080
ENTRYPOINT ["sh", "-c", "java -jar app.jar --server.port=${PORT:-8080}"]
