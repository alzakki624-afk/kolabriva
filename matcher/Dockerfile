FROM rust:1.100-bookworm AS build
WORKDIR /src
COPY matcher/ matcher/
COPY server/resources/views/public/landing.blade.php server/resources/views/public/landing.blade.php
COPY server/resources/views/shared/dialog.blade.php server/resources/views/shared/dialog.blade.php
RUN cargo build --manifest-path matcher/Cargo.toml --locked --release

FROM debian:bookworm-slim
RUN apt-get update && apt-get install -y --no-install-recommends ca-certificates curl \
    && rm -rf /var/lib/apt/lists/* \
    && useradd --system --uid 10001 --create-home matcher
COPY --from=build /src/matcher/target/release/kolabriva-matcher /usr/local/bin/kolabriva-matcher
WORKDIR /tmp
USER 10001:10001
EXPOSE 8081
ENTRYPOINT ["/usr/local/bin/kolabriva-matcher"]
CMD ["serve"]
