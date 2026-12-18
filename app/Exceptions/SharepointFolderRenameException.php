<?php

namespace App\Exceptions;

use Exception;

class SharepointFolderRenameException extends Exception
{
    public function __construct(
        public readonly string $oldPath,
        public readonly string $oldName,
        public readonly string $newName,
        public readonly string $fileableType,
        public readonly mixed $fileableId,
    ) {
        parent::__construct(
            "Failed to rename SharePoint folder from '{$oldName}' to '{$newName}' at path '{$oldPath}'"
        );
    }
}
