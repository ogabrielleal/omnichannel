# PIX e cobrança da assinatura

## Chave configurada

O instalador vem preenchido com a chave informada para o projeto: `75982097699`.

Quando o tipo da chave é `PHONE`, o gerador usa a representação internacional da chave de telefone no payload. O nome do recebedor e a cidade são solicitados no `setup.php`, pois fazem parte dos dados necessários para montar o QR Code estático.

## Fluxo implementado

- gera valor mensal conforme o plano atual;
- gera referência e TXID por fatura;
- gera payload PIX Copia e Cola;
- calcula CRC16 do payload;
- renderiza QR Code no navegador;
- permite copiar o código;
- registra `OPEN`, `REPORTED`, `PAID` e outros estados da fatura;
- renova a assinatura somente quando o administrador SaaS confirma o pagamento.

## O que não é automatizado

Uma chave PIX isolada não fornece à aplicação uma notificação bancária de liquidação. Por isso a aplicação não marca uma cobrança como paga apenas porque o cliente clicou em “Já fiz o pagamento”. Esse clique muda a cobrança para `REPORTED` e exige conferência no painel SaaS.

Para confirmação automática, a próxima integração deve usar um PSP/gateway compatível com API Pix e webhook. O serviço de assinatura e a tabela de faturas já foram separados para receber essa integração sem alterar o ERP operacional.
