{{-- Laravel Go production image: multi-stage build with Node, Go, and the runtime base. --}}
############################################
# Build
############################################
# Both build stages run on this computer's own processor. Only the result is for the server's.
FROM --platform=$BUILDPLATFORM docker.io/library/node:24-alpine AS node-builder
WORKDIR /src

COPY package*.json ./
RUN npm ci

COPY . .
RUN npm run build

############################################
# Go Build
############################################
FROM --platform=$BUILDPLATFORM docker.io/library/golang:1.27-bookworm AS go-builder
WORKDIR /src

COPY go.mod go.sum ./
RUN go mod download

COPY --from=node-builder /src/public ./public
COPY --from=node-builder /src/resources ./resources
COPY --from=node-builder /src/storage ./storage
COPY . .

{{-- CGO_ENABLED=0 for static binary; adjust if SQLite/CGO deps are needed --}}
ENV CGO_ENABLED=0
ARG TARGETOS
ARG TARGETARCH
RUN mkdir -p /out && GOOS=$TARGETOS GOARCH=$TARGETARCH go build -trimpath -ldflags="-s -w" -o /out/app .

############################################
# Runtime
############################################
FROM ghcr.io/luchavez-technologies/larakube-runtime/go:1.27 AS deploy

COPY --from=go-builder /out/app /app/app
COPY --from=node-builder /src/public /app/public
COPY --from=node-builder /src/storage /app/storage

{{-- SSR: copy bootstrap/ssr when present --}}
{{-- COPY --from=node-builder /src/bootstrap/ssr /app/bootstrap/ssr --}}

ENV SERVER_HOST=0.0.0.0
ENV SERVER_PORT=8000
EXPOSE 8000

CMD ["./app"]
