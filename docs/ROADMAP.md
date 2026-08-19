# Roadmap de implementação

## Release 0.1.0 — núcleo operacional

**Concluído nesta entrega:** instalação, autenticação, RBAC, admin base, produtos, estoque transacional, XML em modo análise, financeiro inicial, caixas, PDV offline-first, delivery com reserva, SSE, entregador e auditoria.

## 0.2 — Estoque e compras completos

- múltiplos EANs por produto na UI;
- embalagens/fatores editáveis;
- entrada XML com De/Para por fornecedor;
- rateio de frete/impostos;
- criação de lotes por XML;
- sessões de inventário com coletor PWA;
- Curva ABC real;
- ponto de pedido usando lead time e média móvel;
- pedidos de compra.

## 0.3 — PDV de produção

- desconto com alçada RBAC;
- CPF/CNPJ no cupom;
- promoções Leve X Pague Y e progressivas;
- pagamentos combinados;
- consulta de balcão dedicada;
- fila offline com conflitos e reconciliação;
- comunicação autenticada com agente local;
- drivers de impressora/balança.

## 0.4 — Delivery e logística

- CEP/raio real;
- PIX QR Code/webhook;
- pagamento online;
- atribuição manual e automática de entregador;
- mapa/roteirização;
- captura segura de comprovante;
- notificações.

## 0.5 — Financeiro

- OFX;
- conciliação bancária;
- adquirentes;
- retenções;
- carnê PDF;
- régua de cobrança;
- DRE por competência, centro de custo, filial e canal.

## 0.6 — Fiscal

- certificado A1;
- NF-e 55 / NFC-e 65;
- contingência real;
- fila/reprocessamento;
- pacote XML;
- EFD ICMS/IPI;
- EFD-Contribuições;
- validação externa/homologação contábil.

## 1.0 — produção homologada

- suíte de integração com MySQL real;
- testes E2E por papel;
- observabilidade;
- backups/restauração testados;
- LGPD;
- hardening CSP/MFA/rate limit;
- testes de carga e falha de rede;
- manual operacional e plano de desastre.
