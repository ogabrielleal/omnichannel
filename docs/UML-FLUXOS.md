# UML e fluxos operacionais

Os diagramas são Mermaid para permanecerem versionáveis junto ao código.

## Contexto de componentes

```mermaid
flowchart LR
  U[Usuário ERP] --> CF[Cloudflare/WAF opcional]
  C[Consumidor Delivery] --> CF
  CF --> A[Apache / Hostoo]
  A --> PHP[PHP 8.4 Core]
  PHP --> DB[(MySQL remoto)]
  PHP --> FS[(storage protegido)]
  P[PDV PWA] --> IDB[(IndexedDB)]
  P --> PHP
  P --> LA[Agente local 127.0.0.1:9100]
  PHP --> Q[Observability Queue]
  Q --> MON[Monitor HTTPS opcional]
```

## Autenticação ERP e tenant

```mermaid
sequenceDiagram
  actor User
  participant Web
  participant Auth
  participant DB
  User->>Web: email + senha
  Web->>Auth: login()
  Auth->>DB: buscar user + empresa
  Auth->>DB: registrar login_attempt
  Auth->>Auth: password_verify + assinatura
  Auth-->>Web: session_regenerate_id
  Note over Web,Auth: session contém user_id e empresa_id
  Web->>Auth: requirePermission(action)
  Auth->>DB: user_roles/role_permissions com empresa_id
  Auth-->>Web: allow/deny
```

## PDV offline-first

```mermaid
sequenceDiagram
  actor Operator
  participant PWA
  participant IDB
  participant API
  participant DB
  Operator->>PWA: finaliza venda
  PWA->>IDB: grava venda uuid_local
  PWA->>API: batch sync + CSRF
  API->>DB: SELECT sessão por empresa FOR UPDATE
  API->>DB: verifica uuid_local
  API->>DB: INSERT venda/itens/pagamentos com empresa_id
  API->>DB: baixa estoque transacional
  DB-->>API: commit
  API-->>PWA: processado/idempotente
  PWA->>IDB: remove da fila confirmada
```

## Delivery

```mermaid
sequenceDiagram
  actor Customer
  participant Storefront
  participant API
  participant DB
  Customer->>Storefront: /delivery/?loja=slug
  Storefront->>API: catálogo store=slug
  API->>DB: resolve slug -> empresa_id
  API->>DB: assinatura + feature delivery
  Customer->>API: criar pedido + CSRF + slug
  API->>DB: lock produtos/reservas
  API->>DB: pedido + itens + reservas + evento
  Customer->>API: status uuid + slug
  API->>DB: consulta tenant-bound
```

## Cobrança SaaS

```mermaid
stateDiagram-v2
  [*] --> TRIAL
  TRIAL --> ACTIVE: pagamento confirmado
  TRIAL --> PAST_DUE: trial expirado
  ACTIVE --> PAST_DUE: período expirado
  PAST_DUE --> ACTIVE: pagamento confirmado
  PAST_DUE --> SUSPENDED: tolerância expirada
  SUSPENDED --> ACTIVE: regularização
  ACTIVE --> CANCELLED: cancelamento
```
