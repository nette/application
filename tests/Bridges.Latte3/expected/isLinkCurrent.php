%A%
		echo '<a href="';
		echo %a%$this->global->uiControl->link('default')%a% /* %a% */;
		echo '"';
		echo %a%$presenter->isLinkCurrent() ? 'current'%a% /* %a% */;
		echo '>n:href before n:class</a>

<a href="';
		echo %a%$this->global->uiControl->link('default')%a% /* %a% */;
		echo '"';
		echo %a%$presenter->isLinkCurrent() ? 'current'%a% /* %a% */;
		echo '>n:href after n:class</a>

<a href="';
		echo %a%$this->global->uiControl->link('default')%a% /* %a% */;
		echo '"';
		echo %a%$presenter->isLinkCurrent() ? 'current'%a% /* %a% */;
		echo '>href before n:class</a>

<a';
		echo %a%$presenter->isLinkCurrent() ? 'current'%a% /* %a% */;
		echo ' href="';
		echo %a%$this->global->uiControl->link('default')%a% /* %a% */;
		echo '">href after n:class</a>

<a href="';
		echo %a%$this->global->uiControl->link('default')%a% /* %a% */;
		echo '"';
		echo %a%($this->global->fn->isLinkCurrent)(%a%'default') ? 'current'%a% /* %a% */;
		echo '>custom function</a>
';
%A%
