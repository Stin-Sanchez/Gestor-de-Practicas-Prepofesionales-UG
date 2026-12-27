#!/bin/sh
# Escritura de la API: sh tests/smoke.sh (contenedores arriba; crea, duplica, edita y da de baja un estudiante)
B=http://localhost:8081/api/estudiantes
cat > /tmp/est.json <<'J'
{"cedula":"0901122333","nombres":"Luis","apellidos":"Mora","direccion":"X","fechaNacimiento":"2002-01-01","telefono":"0991234567","correoInstitucional":"luis.mora@ug.edu.ec","carreraId":3,"ciudadId":1,"nivelId":7,"jornadaId":3,"requisitosCumplidos":[1,2]}
J
echo POST;   curl -s -w ' [%{http_code}]\n' -H 'Content-Type: application/json' -XPOST $B -d @/tmp/est.json
echo DUP;    curl -s -w ' [%{http_code}]\n' -H 'Content-Type: application/json' -XPOST $B -d @/tmp/est.json
echo PUT;    curl -s -w ' [%{http_code}]\n' -H 'Content-Type: application/json' -XPUT $B/4 -d @/tmp/est.json
echo DELETE; curl -s -w ' [%{http_code}]\n' -XDELETE $B/4
echo FILTRO; curl -s "$B?estado=Inactivo&q=luis%20mora" | head -c 150; echo
echo MAESTROS; curl -s "http://localhost:8081/api/maestros/generos" | head -c 150; echo
echo VACANTES; curl -s "http://localhost:8081/api/vacantes" | head -c 150; echo
