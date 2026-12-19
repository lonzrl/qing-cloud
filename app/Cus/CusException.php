<?php

namespace App\Cus;

/**
 * CUS 接口业务异常
 *
 * 保留 CUS 返回的业务 code，便于调用方区分：
 *   3002 积分余额不足
 *   1005 操作过于频繁
 *   1001 Token 无效 / 1002 凭证类型错误
 */
class CusException extends \RuntimeException
{
    private int $bizCode;

    public function __construct(string $message, int $bizCode = -1)
    {
        parent::__construct($message);
        $this->bizCode = $bizCode;
    }

    public function getBizCode(): int
    {
        return $this->bizCode;
    }
}
