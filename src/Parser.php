<?php
/**
 * Esta clase convierte una secuencia de tokens en un árbol de sintaxis abstracta (AST) 
 * que representa expresiones lógicas.
 */
class Parser {
    private $tokens;
    private $pos;
    private $len;

    public function __construct($tokens) {
        $this->tokens = $tokens;
        $this->pos = 0;
        $this->len = count($tokens);
    }

    private function peek() {
        return $this->pos < $this->len ? $this->tokens[$this->pos] : null;
    }

    private function consume() {
        return $this->pos < $this->len ? $this->tokens[$this->pos++] : null;
    }

    private function parsePrimary() {
        $t = $this->peek();
        if (!$t) return null;

        if ($t['type'] === 'LPAREN') {
            $this->consume();
            $node = $this->parseExpression();
            $next = $this->consume();
            if (!$next || $next['type'] !== 'RPAREN') throw new Exception('Falta )');
            return $node;
        }
        if ($t['type'] === 'FUNC') {
            $this->consume();
            $name = strtoupper($t['name']);
            $arg = trim($t['arg']);
            if ($name === 'CADENA') return ['type'=>'PHRASE','value'=>$arg];
            if ($name === 'PATRON') return ['type'=>'PATRON','value'=>$arg];
            throw new Exception('Función no soportada: ' . $name);
        }
        if ($t['type'] === 'WORD') {
            $this->consume();
            return ['type'=>'WORD','value'=>$t['text']];
        }
        throw new Exception('Token inesperado: ' . json_encode($t));
    }

    private function parseNot() {
        $t = $this->peek();
        if ($t && $t['type'] === 'NOT') {
            $this->consume();
            $child = $this->parseNot();
            return ['type'=>'NOT','child'=>$child];
        }
        return $this->parsePrimary();
    }

    private function parseAnd() {
        $left = $this->parseNot();
        while (true) {
            $t = $this->peek();
            if ($t && $t['type'] === 'AND') {
                $this->consume();
                $right = $this->parseNot();
                $left = ['type'=>'AND','left'=>$left,'right'=>$right];
            } else break;
        }
        return $left;
    }

    private function parseExpression() {
        $left = $this->parseAnd();
        while (true) {
            $t = $this->peek();
            if ($t && $t['type'] === 'OR') {
                $this->consume();
                $right = $this->parseAnd();
                $left = ['type'=>'OR','left'=>$left,'right'=>$right];
            } else break;
        }
        return $left;
    }

    public function parse() {
        $root = $this->parseExpression();
        if ($this->pos < $this->len) throw new Exception('Tokens sobrantes en la consulta');
        return $root;
    }
}
